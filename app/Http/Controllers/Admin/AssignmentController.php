<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Assignment;
use App\Models\AssignmentOfficer;
use App\Models\OfficerReport;
use App\Models\Respondent;
use App\Models\Schedule;
use App\Models\User;
use App\Services\GoogleSheetService;
use App\Services\SimpleExcelParser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AssignmentController extends Controller
{
    protected GoogleSheetService $sheetService;
    protected SimpleExcelParser $excelParser;

    public function __construct(GoogleSheetService $sheetService, SimpleExcelParser $excelParser)
    {
        $this->sheetService = $sheetService;
        $this->excelParser = $excelParser;
    }

    /**
     * Display a listing of assignments.
     */
    public function index(Request $request)
    {
        $query = Assignment::withCount(['officers', 'respondents'])
            ->with('creator');

        // Search
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Filter status
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        // Stats
        $totalAssignments = Assignment::count();
        $totalOngoing = Assignment::where('status', 'ongoing')->count();
        $totalCompleted = Assignment::where('status', 'completed')->count();
        $totalDraft = Assignment::where('status', 'draft')->count();
        $globalAssignmentEnabled = Assignment::isGlobalPortalEnabled();

        $allForVis = Assignment::all();
        $totalManualActive = $allForVis->filter(fn($a) => $a->visibilityStatus() === 'manual_active')->count();
        $totalPeriodActive = $allForVis->filter(fn($a) => $a->visibilityStatus() === 'period_active')->count();
        $totalVisibleToOfficers = $allForVis->filter(fn($a) => $a->shouldBeShownToOfficer())->count();

        $assignments = $query->latest()->paginate(10)->withQueryString();

        // Get list of officers for quick assignment modals
        $officers = User::fieldStaff()->where('status', 'active')->orderBy('name')->get();
        $basisDefaults = OfficerReport::getMasterBasisSettings();
        $surveyRoleOptions = AssignmentOfficer::SURVEY_ROLE_OPTIONS;
        $allRoleOptions = AssignmentOfficer::ALL_ROLE_OPTIONS;

        return view('admin.assignments.index', compact(
            'assignments',
            'totalAssignments',
            'totalOngoing',
            'totalCompleted',
            'totalDraft',
            'globalAssignmentEnabled',
            'totalManualActive',
            'totalPeriodActive',
            'totalVisibleToOfficers',
            'officers',
            'basisDefaults',
            'surveyRoleOptions',
            'allRoleOptions'
        ));
    }

    /**
     * Store a newly created assignment.
     */
    public function store(Request $request)
    {
        $validated = $this->validateAssignmentRequest($request, true);
        $basis = $this->buildAssignmentBasisPayload($validated);
        if ($request->input('team_structure') === 'two_tier') {
            $surveyRoles = [AssignmentOfficer::ROLE_PPL, AssignmentOfficer::ROLE_PML];
        } elseif ($request->input('team_structure') === 'three_tier') {
            $surveyRoles = [AssignmentOfficer::ROLE_PPL, AssignmentOfficer::ROLE_PML, AssignmentOfficer::ROLE_PENGAWAS_KABUPATEN];
        } else {
            $surveyRoles = !empty($validated['activity_roles'])
                ? AssignmentOfficer::normalizeRoles($validated['activity_roles'])
                : array_keys(AssignmentOfficer::SURVEY_ROLE_OPTIONS);
        }

        $assignment = Assignment::create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'location' => !empty($validated['location']) ? $validated['location'] : 'Kabupaten Kolaka Utara',
            'basis_dipa' => $basis['basis_dipa'],
            'st_number' => $basis['st_number'],
            'st_date' => $basis['st_date'],
            'basis_st' => $basis['basis_st'],
            'target_respondents' => $validated['target_respondents'] ?? 0,
            'activity_roles' => $surveyRoles,
            'status' => $validated['status'],
            'is_enabled_by_admin' => $request->boolean('is_enabled_by_admin', false),
            'created_by' => Auth::id(),
        ]);

        // Attach initial officers if selected
        if (!empty($validated['officer_ids'])) {
            $selectedUsers = User::whereIn('id', $validated['officer_ids'])->get()->keyBy('id');
            $defaultOfficerRoles = !empty($validated['default_officer_roles'])
                ? AssignmentOfficer::normalizeRoles($validated['default_officer_roles'])
                : null;

            foreach ($validated['officer_ids'] as $officerId) {
                $selectedUser = $selectedUsers->get($officerId);
                $memberRoles = $defaultOfficerRoles ?? [];

                $memberType = AssignmentOfficer::resolveMemberType(
                    null,
                    null,
                    $memberRoles,
                    $selectedUser?->role,
                    $selectedUser?->position,
                    $selectedUser?->nik
                );

                AssignmentOfficer::firstOrCreate(
                    [
                        'assignment_id' => $assignment->id,
                        'user_id' => $officerId,
                    ],
                    [
                        'member_type' => $memberType,
                        'origin_location' => $selectedUser?->resolved_origin_location ?? 'Kolaka Utara',
                        'destination_location' => null,
                        'specific_task' => null,
                        'activity_roles' => $memberRoles,
                        'activity_role' => !empty($memberRoles) ? implode(', ', $memberRoles) : null,
                        'status' => 'pending',
                    ]
                );
            }
        }

        // If excel file was uploaded directly in the form, process & allocate respondents & officers
        $extraMsg = '';
        if ($request->hasFile('excel_file')) {
            $file = $request->file('excel_file');
            $ext = $file->getClientOriginalExtension();
            try {
                $parsedRows = $this->excelParser->parse($file->getRealPath(), $ext);
                $counts = $this->processParsedRowsForAssignment($assignment, $parsedRows);
                if ($counts['respondents'] > 0) {
                    $extraMsg = " Sebanyak {$counts['respondents']} sampel responden dan {$counts['officers']} petugas berhasil dialokasikan dari berkas Excel.";
                }
            } catch (\Throwable $e) {
                // Log and continue
            }
        }

        // Sync to Google Sheet if configured
        if ($this->sheetService->isConfigured()) {
            $this->sheetService->insert('assignments', [
                'id' => $assignment->id,
                'title' => $assignment->title,
                'description' => $assignment->description ?? '',
                'start_date' => $assignment->start_date->toDateString(),
                'end_date' => $assignment->end_date->toDateString(),
                'location' => $assignment->location,
                'status' => $assignment->status,
                'created_by' => $assignment->created_by,
                'created_at' => $assignment->created_at->toISOString(),
                'updated_at' => $assignment->updated_at->toISOString(),
            ]);
        }

        ActivityLog::log(
            'create',
            'assignments',
            "Membuat kegiatan baru: {$assignment->title} di {$assignment->location}."
        );

        return redirect()->route('admin.assignments.show', $assignment)
            ->with('success', "Kegiatan '{$assignment->title}' berhasil dibuat!{$extraMsg} Silakan tentukan pembagian tugas masing-masing petugas.");
    }

    /**
     * Display the specified assignment details with officer assignments.
     */
    public function show(Assignment $assignment)
    {
        $assignment->load([
            'creator',
            'assignmentOfficers.user',
            'respondents.officer',
            'respondentBasts.respondent',
            'officerBasts.officer',
        ]);

        // Available active officers not yet assigned to this activity
        $assignedUserIds = $assignment->assignmentOfficers->pluck('user_id')->toArray();
        $availableOfficers = User::fieldStaff()
            ->where('status', 'active')
            ->whereNotIn('id', $assignedUserIds)
            ->orderBy('name')
            ->get();

        $surveyRoles = $assignment->configured_roles;
        $allRoleOptions = AssignmentOfficer::ALL_ROLE_OPTIONS;

        $activeOfficersCount = $assignment->assignmentOfficers->where('is_active', true)->count();
        $inactiveOfficersCount = $assignment->assignmentOfficers->where('is_active', false)->count();

        $memberTypeCounts = [
            AssignmentOfficer::TYPE_ORGANIK => $assignment->assignmentOfficers
                ->filter(fn($ao) => ($ao->is_active ?? true) && $ao->resolved_member_type === AssignmentOfficer::TYPE_ORGANIK)
                ->count(),
            AssignmentOfficer::TYPE_MITRA => $assignment->assignmentOfficers
                ->filter(fn($ao) => ($ao->is_active ?? true) && $ao->resolved_member_type === AssignmentOfficer::TYPE_MITRA)
                ->count(),
        ];

        $roleCounts = [];
        foreach (array_keys($allRoleOptions) as $roleKey) {
            $count = $assignment->assignmentOfficers
                ->filter(fn($ao) => ($ao->is_active ?? true) && $ao->hasRole($roleKey))
                ->count();
            if ($count > 0 || in_array($roleKey, $surveyRoles, true)) {
                $roleCounts[$roleKey] = $count;
            }
        }

        return view('admin.assignments.show', compact(
            'assignment',
            'availableOfficers',
            'surveyRoles',
            'allRoleOptions',
            'roleCounts',
            'memberTypeCounts',
            'activeOfficersCount',
            'inactiveOfficersCount'
        ));
    }

    /**
     * Update the specified assignment.
     */
    public function update(Request $request, Assignment $assignment)
    {
        $validated = $this->validateAssignmentRequest($request, false);
        $basis = $this->buildAssignmentBasisPayload($validated);
        if ($request->input('team_structure') === 'two_tier') {
            $surveyRoles = [AssignmentOfficer::ROLE_PPL, AssignmentOfficer::ROLE_PML];
        } elseif ($request->input('team_structure') === 'three_tier') {
            $surveyRoles = [AssignmentOfficer::ROLE_PPL, AssignmentOfficer::ROLE_PML, AssignmentOfficer::ROLE_PENGAWAS_KABUPATEN];
        } else {
            $surveyRoles = !empty($validated['activity_roles'])
                ? AssignmentOfficer::normalizeRoles($validated['activity_roles'])
                : $assignment->configured_roles;
        }

        $assignment->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'location' => !empty($validated['location']) ? $validated['location'] : ($assignment->location ?: 'Kabupaten Kolaka Utara'),
            'basis_dipa' => $basis['basis_dipa'],
            'st_number' => $basis['st_number'],
            'st_date' => $basis['st_date'],
            'basis_st' => $basis['basis_st'],
            'target_respondents' => $validated['target_respondents'] ?? 0,
            'activity_roles' => $surveyRoles,
            'status' => $validated['status'],
            'is_enabled_by_admin' => $request->has('is_enabled_by_admin')
                ? $request->boolean('is_enabled_by_admin')
                : $assignment->is_enabled_by_admin,
        ]);

        if ($this->sheetService->isConfigured()) {
            $this->sheetService->update('assignments', $assignment->id, [
                'title' => $assignment->title,
                'description' => $assignment->description ?? '',
                'start_date' => $assignment->start_date->toDateString(),
                'end_date' => $assignment->end_date->toDateString(),
                'location' => $assignment->location,
                'status' => $assignment->status,
                'updated_at' => now()->toISOString(),
            ]);
        }

        ActivityLog::log(
            'update',
            'assignments',
            "Memperbarui data kegiatan: {$assignment->title}."
        );

        return back()->with('success', "Data kegiatan '{$assignment->title}' berhasil diperbarui!");
    }

    /**
     * Remove the specified assignment from storage.
     */
    public function destroy(Assignment $assignment)
    {
        $title = $assignment->title;
        $id = $assignment->id;

        DB::transaction(function () use ($assignment) {
            $assignment->assignmentOfficers()->delete();
            $assignment->forceDelete();
        });

        if ($this->sheetService->isConfigured()) {
            $this->sheetService->delete('assignments', $id, true);
        }

        ActivityLog::log(
            'delete',
            'assignments',
            "Menghapus permanen kegiatan: {$title}."
        );

        return redirect()->route('admin.assignments.index')->with('success', "Kegiatan '{$title}' berhasil dihapus permanen.");
    }

    /**
     * Aksi massal (pilih lebih dari satu kegiatan via checkbox tabel).
     */
    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['set_ongoing', 'set_completed', 'set_draft', 'set_cancelled', 'enable_admin', 'disable_admin', 'delete', 'assign_officers'])],
            'assignment_ids' => ['required', 'array', 'min:1'],
            'assignment_ids.*' => ['integer', 'exists:assignments,id'],
            'officer_id' => ['nullable', 'exists:users,id'],
            'officer_ids' => ['nullable', 'array'],
            'officer_ids.*' => ['integer', 'exists:users,id'],
            'specific_task' => ['nullable', 'string', 'max:500'],
            'activity_roles' => ['nullable', 'array', 'min:1'],
            'activity_roles.*' => ['string', Rule::in(array_keys(AssignmentOfficer::ALL_ROLE_OPTIONS))],
        ], [
            'assignment_ids.required' => 'Pilih minimal satu kegiatan untuk melakukan aksi massal.',
            'assignment_ids.min' => 'Pilih minimal satu kegiatan untuk melakukan aksi massal.',
        ]);

        if ($validated['action'] === 'assign_officers' && empty($validated['officer_id']) && empty($validated['officer_ids'])) {
            return back()->with('error', 'Pilih minimal satu petugas atau pegawai yang akan ditugaskan.');
        }

        $action = $validated['action'];
        $assignmentIds = array_unique($validated['assignment_ids']);
        $assignments = Assignment::whereIn('id', $assignmentIds)->get();
        $affectedCount = 0;
        $msg = '';

        switch ($action) {
            case 'set_ongoing':
                foreach ($assignments as $assignment) {
                    $assignment->update(['status' => 'ongoing']);
                    if ($this->sheetService->isConfigured()) {
                        $this->sheetService->update('assignments', $assignment->id, [
                            'status' => 'ongoing',
                            'updated_at' => now()->toISOString(),
                        ]);
                    }
                    $affectedCount++;
                }
                $msg = "Sebanyak {$affectedCount} kegiatan berhasil diubah statusnya menjadi Sedang Berjalan (Aktif).";
                break;

            case 'set_completed':
                foreach ($assignments as $assignment) {
                    $assignment->update(['status' => 'completed']);
                    if ($this->sheetService->isConfigured()) {
                        $this->sheetService->update('assignments', $assignment->id, [
                            'status' => 'completed',
                            'updated_at' => now()->toISOString(),
                        ]);
                    }
                    $affectedCount++;
                }
                $msg = "Sebanyak {$affectedCount} kegiatan berhasil diubah statusnya menjadi Selesai (Tuntas).";
                break;

            case 'set_draft':
                foreach ($assignments as $assignment) {
                    $assignment->update(['status' => 'draft']);
                    if ($this->sheetService->isConfigured()) {
                        $this->sheetService->update('assignments', $assignment->id, [
                            'status' => 'draft',
                            'updated_at' => now()->toISOString(),
                        ]);
                    }
                    $affectedCount++;
                }
                $msg = "Sebanyak {$affectedCount} kegiatan berhasil diubah statusnya menjadi Draft.";
                break;

            case 'set_cancelled':
                foreach ($assignments as $assignment) {
                    $assignment->update(['status' => 'cancelled']);
                    if ($this->sheetService->isConfigured()) {
                        $this->sheetService->update('assignments', $assignment->id, [
                            'status' => 'cancelled',
                            'updated_at' => now()->toISOString(),
                        ]);
                    }
                    $affectedCount++;
                }
                $msg = "Sebanyak {$affectedCount} kegiatan berhasil dibatalkan.";
                break;

            case 'enable_admin':
                foreach ($assignments as $assignment) {
                    $assignment->update(['is_enabled_by_admin' => true]);
                    $affectedCount++;
                }
                $msg = "Sebanyak {$affectedCount} penugasan diaktifkan secara manual oleh Admin (Aktif Manual).";
                break;

            case 'disable_admin':
                foreach ($assignments as $assignment) {
                    $assignment->update(['is_enabled_by_admin' => false]);
                    $affectedCount++;
                }
                $msg = "Aktif manual untuk {$affectedCount} penugasan dinonaktifkan (mengikuti aturan periode tanggal).";
                break;

            case 'delete':
                DB::transaction(function () use ($assignments, &$affectedCount) {
                    foreach ($assignments as $assignment) {
                        $id = $assignment->id;
                        $assignment->assignmentOfficers()->delete();
                        $assignment->forceDelete();
                        if ($this->sheetService->isConfigured()) {
                            $this->sheetService->delete('assignments', $id, true);
                        }
                        $affectedCount++;
                    }
                });
                $msg = "Sebanyak {$affectedCount} kegiatan berhasil dihapus permanen.";
                break;

            case 'assign_officers':
                $officerIds = [];
                if (!empty($validated['officer_ids'])) {
                    $officerIds = array_merge($officerIds, $validated['officer_ids']);
                }
                if (!empty($validated['officer_id'])) {
                    $officerIds[] = $validated['officer_id'];
                }
                $officerIds = array_unique(array_filter($officerIds));

                $task = !empty($validated['specific_task']) ? $validated['specific_task'] : 'Pencacahan Lapangan';
                $explicitRoles = !empty($validated['activity_roles'])
                    ? AssignmentOfficer::normalizeRoles($validated['activity_roles'])
                    : null;
                $bulkUsers = User::whereIn('id', $officerIds)->get()->keyBy('id');
                $assignedCount = 0;

                foreach ($assignments as $assignment) {
                    foreach ($officerIds as $officerId) {
                        $exists = AssignmentOfficer::where('assignment_id', $assignment->id)
                            ->where('user_id', $officerId)
                            ->exists();

                        if (!$exists) {
                            $memberUser = $bulkUsers->get($officerId);
                            $resolvedRoles = $explicitRoles ?? [];

                            $memberType = AssignmentOfficer::resolveMemberType(
                                $validated['member_type'] ?? null,
                                $task,
                                $resolvedRoles,
                                $memberUser?->role,
                                $memberUser?->position,
                                $memberUser?->nik
                            );

                            $record = AssignmentOfficer::create([
                                'assignment_id' => $assignment->id,
                                'user_id' => $officerId,
                                'member_type' => $memberType,
                                'origin_location' => $memberUser?->resolved_origin_location ?? 'Kolaka Utara',
                                'destination_location' => null,
                                'specific_task' => $task ?: null,
                                'activity_role' => !empty($resolvedRoles) ? implode(', ', $resolvedRoles) : null,
                                'activity_roles' => $resolvedRoles,
                                'status' => 'pending',
                            ]);

                            if ($this->sheetService->isConfigured()) {
                                $this->sheetService->insert('assignment_officers', [
                                    'id' => $record->id,
                                    'assignment_id' => $assignment->id,
                                    'user_id' => $officerId,
                                    'specific_task' => $task,
                                    'status' => 'pending',
                                    'progress_notes' => '',
                                    'created_at' => now()->toISOString(),
                                    'updated_at' => now()->toISOString(),
                                ]);
                            }
                            $assignedCount++;
                        }
                    }
                }
                $countPeople = count($officerIds);
                $msg = "Sebanyak {$countPeople} petugas/pegawai berhasil ditugaskan ke {$assignments->count()} kegiatan (total {$assignedCount} alokasi penugasan baru).";
                $affectedCount = $assignedCount;
                break;
        }

        ActivityLog::log(
            'bulk_update',
            'assignments',
            "Melakukan aksi massal '{$action}' pada {$affectedCount} kegiatan."
        );

        return back()->with('success', $msg);
    }

    /**
     * Assign one or multiple officers with a specific task.
     */
    public function assignOfficer(Request $request, Assignment $assignment)
    {
        $hasUserIdsArray = $request->has('user_ids') && is_array($request->input('user_ids'));

        $validated = $request->validate([
            'user_id' => $hasUserIdsArray
                ? ['nullable', 'exists:users,id']
                : [
                    'required',
                    'exists:users,id',
                    Rule::unique('assignment_officers', 'user_id')->where('assignment_id', $assignment->id),
                ],
            'user_ids' => $hasUserIdsArray
                ? ['required', 'array', 'min:1']
                : ['nullable', 'array'],
            'user_ids.*' => ['integer', 'exists:users,id'],
            'member_type' => ['nullable', Rule::in(AssignmentOfficer::MEMBER_TYPES)],
            'origin_location' => ['nullable', 'string', 'max:255'],
            'destination_location' => ['nullable', 'string', 'max:255'],
            'specific_task' => ['nullable', 'string', 'max:500'],
            'activity_roles' => ['nullable', 'array', 'min:1'],
            'activity_roles.*' => ['string', Rule::in(array_keys(AssignmentOfficer::ALL_ROLE_OPTIONS))],
            'activity_role' => ['nullable', 'string', 'max:120'],
            'progress_notes' => ['nullable', 'string', 'max:500'],
        ], [
            'user_id.required' => 'Petugas wajib dipilih.',
            'user_id.unique' => 'Petugas ini sudah ditugaskan pada kegiatan ini.',
            'user_ids.required' => 'Pilih minimal satu petugas atau pegawai.',
            'user_ids.min' => 'Pilih minimal satu petugas atau pegawai.',
            'activity_roles.min' => 'Pilih minimal satu tugas spesifik petugas pada kegiatan ini.',
        ]);

        $targetIds = collect($validated['user_ids'] ?? [])
            ->when(!empty($validated['user_id']), fn($c) => $c->push((int) $validated['user_id']))
            ->map(fn($id) => (int) $id)
            ->filter(fn($id) => $id > 0)
            ->unique()
            ->values();

        if ($targetIds->isEmpty()) {
            return back()->withErrors(['user_ids' => 'Pilih minimal satu petugas atau pegawai.'])->withInput();
        }

        $alreadyAssignedIds = AssignmentOfficer::where('assignment_id', $assignment->id)
            ->whereIn('user_id', $targetIds)
            ->pluck('user_id')
            ->all();

        $newIds = $targetIds->reject(fn($id) => in_array($id, $alreadyAssignedIds, true))->values();
        if ($newIds->isEmpty()) {
            return back()->with('error', 'Semua petugas yang dipilih sudah ditugaskan pada kegiatan ini.');
        }

        $usersById = User::whereIn('id', $newIds)->get()->keyBy('id');
        $specificTaskInput = trim((string) ($validated['specific_task'] ?? ''));
        $isSingleAssign = $newIds->count() === 1;
        $createdRecords = [];

        foreach ($newIds as $officerId) {
            $user = $usersById->get($officerId);
            if (!$user) {
                continue;
            }

            $hasExplicitRoleInput = !empty($validated['activity_roles']) || !empty($validated['activity_role']) || $specificTaskInput !== '';
            $roles = $hasExplicitRoleInput
                ? AssignmentOfficer::resolveRolesForRow(
                    $validated['activity_roles'] ?? null,
                    $validated['activity_role'] ?? null,
                    $specificTaskInput,
                    $user->role,
                    $user->position
                )
                : [];

            $specificTask = $specificTaskInput !== '' ? $specificTaskInput : (!empty($roles) ? implode(', ', $roles) : null);

            $memberType = AssignmentOfficer::resolveMemberType(
                $isSingleAssign ? ($validated['member_type'] ?? null) : null,
                $specificTask,
                $roles,
                $user->role,
                $user->position,
                $user->nik
            );

            $originLoc = ($isSingleAssign && !empty($validated['origin_location']))
                ? $validated['origin_location']
                : ($user->resolved_origin_location);
            $rawDestInput = trim((string) ($validated['destination_location'] ?? ''));
            $destinationLoc = $rawDestInput !== '' ? $rawDestInput : null;

            $officerRecord = AssignmentOfficer::create([
                'assignment_id' => $assignment->id,
                'user_id' => $officerId,
                'member_type' => $memberType,
                'origin_location' => $originLoc,
                'destination_location' => $destinationLoc,
                'specific_task' => $specificTask,
                'activity_role' => !empty($roles) ? implode(', ', $roles) : null,
                'activity_roles' => $roles,
                'status' => 'pending',
                'progress_notes' => $validated['progress_notes'] ?? null,
            ]);

            $createdRecords[] = ['record' => $officerRecord, 'user' => $user];

            if ($this->sheetService->isConfigured()) {
                $this->sheetService->insert('assignment_officers', [
                    'id' => $officerRecord->id,
                    'assignment_id' => $assignment->id,
                    'user_id' => $user->id,
                    'specific_task' => $officerRecord->specific_task,
                    'activity_role' => $officerRecord->activity_role,
                    'status' => $officerRecord->status,
                    'progress_notes' => $officerRecord->progress_notes ?? '',
                    'created_at' => now()->toISOString(),
                    'updated_at' => now()->toISOString(),
                ]);
            }
        }

        if (empty($createdRecords)) {
            return back()->with('error', 'Tidak ada petugas valid yang berhasil ditugaskan.');
        }

        if (count($createdRecords) === 1) {
            $singleUser = $createdRecords[0]['user'];
            $singleRecord = $createdRecords[0]['record'];
            $singleRoleText = $singleRecord->roles_summary ?: 'Belum Pilih Role';

            ActivityLog::log(
                'create',
                'assignments',
                "Menugaskan petugas {$singleUser->name} ({$singleRoleText}) pada kegiatan {$assignment->title}."
            );

            return back()->with('success', "Petugas {$singleUser->name} ({$singleRoleText}) berhasil ditugaskan!");
        }

        $countAdded = count($createdRecords);
        $rolesSummary = $createdRecords[0]['record']->roles_summary ?: 'Belum Pilih Role';
        $skippedCount = count($alreadyAssignedIds);
        $skippedMsg = $skippedCount > 0 ? " ({$skippedCount} petugas lainnya sudah terdaftar sebelumnya)." : '';

        ActivityLog::log(
            'create',
            'assignments',
            "Menugaskan {$countAdded} petugas sekaligus ({$rolesSummary}) pada kegiatan {$assignment->title}."
        );

        return back()->with('success', "Sebanyak {$countAdded} petugas ({$rolesSummary}) berhasil ditugaskan ke kegiatan ini!{$skippedMsg}");
    }

    /**
     * Update an officer's specific task, role(s), status, or progress notes.
     */
    public function updateOfficerTask(Request $request, Assignment $assignment, AssignmentOfficer $assignmentOfficer)
    {
        abort_if((int) $assignmentOfficer->assignment_id !== (int) $assignment->id, 404);

        $validated = $request->validate([
            'member_type' => ['nullable', Rule::in(AssignmentOfficer::MEMBER_TYPES)],
            'origin_location' => ['nullable', 'string', 'max:255'],
            'destination_location' => ['nullable', 'string', 'max:255'],
            'specific_task' => ['nullable', 'string', 'max:500'],
            'activity_roles' => ['nullable', 'array', 'min:1'],
            'activity_roles.*' => ['string', Rule::in(array_keys(AssignmentOfficer::ALL_ROLE_OPTIONS))],
            'activity_role' => ['nullable', 'string', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(['pending', 'in_progress', 'completed'])],
            'progress_notes' => ['nullable', 'string', 'max:500'],
        ], [
            'activity_roles.min' => 'Pilih minimal satu tugas spesifik petugas pada kegiatan ini.',
        ]);

        $specificTask = trim((string) ($validated['specific_task'] ?? ''));
        $resolvedRoles = $assignmentOfficer->roles_list;
        if ($request->has('activity_roles') || $request->filled('activity_role')) {
            $resolvedRoles = AssignmentOfficer::resolveRolesForRow(
                $validated['activity_roles'] ?? null,
                $validated['activity_role'] ?? null,
                $specificTask,
                $assignmentOfficer->user?->role,
                $assignmentOfficer->user?->position
            );
        }

        if ($specificTask === '') {
            $specificTask = implode(', ', $resolvedRoles);
        }

        $updatePayload = [
            'specific_task' => $specificTask,
            'status' => $validated['status'],
            'progress_notes' => $validated['progress_notes'] ?? null,
        ];

        if ($request->has('origin_location')) {
            $updatePayload['origin_location'] = $validated['origin_location'] ?: null;
        }

        if ($request->has('destination_location')) {
            $updatePayload['destination_location'] = $validated['destination_location'] ?: null;
        }

        if ($request->has('member_type') && !empty($validated['member_type'])) {
            $updatePayload['member_type'] = $validated['member_type'];
        }

        if ($request->has('is_active')) {
            $updatePayload['is_active'] = $request->boolean('is_active');
        }

        if ($request->has('activity_roles') || $request->filled('activity_role')) {
            $updatePayload['activity_roles'] = $resolvedRoles;
            $updatePayload['activity_role'] = implode(', ', $resolvedRoles);
        }

        $assignmentOfficer->update($updatePayload);

        if ($this->sheetService->isConfigured()) {
            $this->sheetService->update('assignment_officers', $assignmentOfficer->id, [
                'specific_task' => $assignmentOfficer->specific_task,
                'activity_role' => $assignmentOfficer->activity_role,
                'status' => $assignmentOfficer->status,
                'progress_notes' => $assignmentOfficer->progress_notes ?? '',
                'updated_at' => now()->toISOString(),
            ]);
        }

        ActivityLog::log(
            'update',
            'assignments',
            "Memperbarui tugas petugas {$assignmentOfficer->user->name} ({$assignmentOfficer->roles_summary}) pada kegiatan {$assignment->title}."
        );

        return back()->with('success', 'Rincian tugas, role, dan status petugas berhasil diperbarui!');
    }

    /**
     * Toggle active/inactive status for an officer assigned to an activity.
     */
    public function toggleOfficerActive(Request $request, Assignment $assignment, AssignmentOfficer $assignmentOfficer)
    {
        abort_if((int) $assignmentOfficer->assignment_id !== (int) $assignment->id, 404);

        $newState = $request->has('is_active')
            ? $request->boolean('is_active')
            : !((bool) $assignmentOfficer->is_active);

        $assignmentOfficer->update(['is_active' => $newState]);

        $officerName = $assignmentOfficer->user?->name ?? 'Petugas Lapangan';
        $statusText = $newState ? 'Aktif' : 'Tidak Aktif';

        ActivityLog::log(
            'toggle_status',
            'assignments',
            "Mengubah status keaktifan petugas {$officerName} pada kegiatan {$assignment->title} menjadi {$statusText}."
        );

        $msg = $newState
            ? "Petugas {$officerName} berhasil diaktifkan kembali pada kegiatan ini."
            : "Petugas {$officerName} dinonaktifkan dari kegiatan ini (histori tetap tersimpan dan kartu tugas disembunyikan dari akun petugas).";

        return back()->with('success', $msg);
    }

    /**
     * Remove an officer from an assignment.
     */
    public function removeOfficer(Assignment $assignment, AssignmentOfficer $assignmentOfficer)
    {
        $officerName = $assignmentOfficer->user->name;
        $id = $assignmentOfficer->id;
        $assignmentOfficer->delete();

        if ($this->sheetService->isConfigured()) {
            $this->sheetService->delete('assignment_officers', $id, false);
        }

        ActivityLog::log(
            'delete',
            'assignments',
            "Membatalkan penugasan petugas {$officerName} dari kegiatan {$assignment->title}."
        );

        return back()->with('success', "Penugasan untuk {$officerName} telah dihapus.");
    }

    private function validateAssignmentRequest(Request $request, bool $includeOfficers): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'location' => ['nullable', 'string', 'max:255'],
            'basis_dipa' => ['nullable', 'string', 'max:1000'],
            'st_number' => ['nullable', 'string', 'max:150'],
            'st_date' => ['nullable', 'date'],
            'basis_st' => ['nullable', 'string', 'max:1000'],
            'target_respondents' => ['nullable', 'integer', 'min:0'],
            'team_structure' => ['nullable', 'string', 'in:two_tier,three_tier'],
            'activity_roles' => ['nullable', 'array', 'min:1'],
            'activity_roles.*' => ['string', Rule::in(array_keys(AssignmentOfficer::ALL_ROLE_OPTIONS))],
            'status' => ['required', Rule::in(['draft', 'ongoing', 'completed', 'cancelled'])],
            'is_enabled_by_admin' => ['nullable', 'boolean'],
            'excel_file' => ['nullable', 'file', 'extensions:xlsx,xls,csv,txt', 'max:10240'],
        ];

        if ($includeOfficers) {
            $rules['officer_ids'] = ['nullable', 'array'];
            $rules['officer_ids.*'] = ['exists:users,id'];
            $rules['default_officer_roles'] = ['nullable', 'array', 'min:1'];
            $rules['default_officer_roles.*'] = ['string', Rule::in(array_keys(AssignmentOfficer::ALL_ROLE_OPTIONS))];
        }

        return $request->validate($rules, [
            'title.required' => 'Judul kegiatan wajib diisi.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'end_date.required' => 'Tanggal selesai wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'target_respondents.integer' => 'Target responden harus berupa angka bulat positif.',
            'target_respondents.min' => 'Target responden tidak boleh bernilai negatif.',
        ]);
    }

    private function buildAssignmentBasisPayload(array $validated): array
    {
        $defaults = OfficerReport::getMasterBasisSettings();
        $basisDipa = trim((string) ($validated['basis_dipa'] ?? '')) ?: $defaults['basis_dipa'];
        $stNumber = trim((string) ($validated['st_number'] ?? '')) ?: $defaults['st_number'];
        $stDate = !empty($validated['st_date']) ? $validated['st_date'] : $defaults['st_date'];
        $basisSt = trim((string) ($validated['basis_st'] ?? ''));

        if ($basisSt === '') {
            $basisSt = OfficerReport::formatBasisSt($stNumber, $stDate);
        }

        return [
            'basis_dipa' => $basisDipa,
            'st_number' => $stNumber,
            'st_date' => $stDate,
            'basis_st' => $basisSt,
        ];
    }

    /**
     * Download CSV/Excel template for bulk activity & officer assignments.
     */
    public function downloadTemplate(Request $request)
    {
        // Template kolom resmi: NO, Nama Petugas, NIK/NIP, Role, Wilayah Tugas, Nama Kegiatan
        // (Wilayah Asal otomatis ditarik dari Manajemen Pengguna berdasarkan NIK/NIP atau Nama)
        $headersList = [
            'NO',
            'Nama Petugas',
            'NIK/NIP',
            'Role',
            'Wilayah Tugas',
            'Nama Kegiatan',
        ];

        $sampleRows = [
            [
                '1',
                'Abd. Muis',
                '',
                'PPL',
                'Wawo',
                'Pendataan Lapangan Profil Responden Pertanian 2026',
            ],
            [
                '2',
                'Asma Rahmani Nurfaidah, S.Tr.Stat.',
                '',
                'PML',
                'Wawo',
                'Pendataan Lapangan Profil Responden Pertanian 2026',
            ],
            [
                '3',
                'Narendra',
                '',
                'Pengawas Kab.',
                'Kabupaten Kolaka Utara',
                'Pendataan Lapangan Profil Responden Pertanian 2026',
            ],
        ];

        if ($request->query('format') === 'xlsx') {
            $tmpPath = tempnam(sys_get_temp_dir(), 'tpl_xlsx') . '.xlsx';
            $this->createCleanXlsxTemplate($tmpPath, $headersList, $sampleRows);

            return response()->stream(function () use ($tmpPath) {
                readfile($tmpPath);
                @unlink($tmpPath);
            }, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename=Template_Kegiatan_dan_Sampel_SIMPEL.xlsx',
            ]);
        }

        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename=Template_Kegiatan_dan_Sampel_SIMPEL.csv',
        ];

        $callback = function () use ($headersList, $sampleRows) {
            $handle = fopen('php://output', 'w');
            // Write UTF-8 BOM so Excel opens with proper encoding
            fputs($handle, "\xEF\xBB\xBF");

            // Header matching the template exactly with sample data rows
            fputcsv($handle, $headersList);
            foreach ($sampleRows as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Generate an XLSX template file matching the Daftar Petugas & Rincian Tugas table format.
     */
    protected function createCleanXlsxTemplate(string $outputPath, array $headers, array $sampleRows = []): void
    {
        $zip = new \ZipArchive();
        if ($zip->open($outputPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \Exception("Tidak dapat membuat berkas Excel template.");
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>
</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>
</Relationships>');

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="Daftar Petugas" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>');

        // Shared strings list
        $sharedStrings = [];
        foreach ($headers as $h) {
            $sharedStrings[] = (string) $h;
        }
        foreach ($sampleRows as $row) {
            foreach ($row as $cell) {
                $sharedStrings[] = (string) $cell;
            }
        }

        $ssXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="'.count($sharedStrings).'" uniqueCount="'.count($sharedStrings).'">';
        foreach ($sharedStrings as $str) {
            $ssXml .= '<si><t>' . htmlspecialchars($str, ENT_XML1) . '</t></si>';
        }
        $ssXml .= '</sst>';
        $zip->addFromString('xl/sharedStrings.xml', $ssXml);

        // Column widths
        $widths = [
            1 => 8,   // NO
            2 => 36,  // Nama Petugas
            3 => 22,  // NIK/NIP
            4 => 22,  // Role
            5 => 26,  // Wilayah Tugas
            6 => 48,  // Nama Kegiatan
        ];

        $colsXml = '<cols>';
        for ($col = 1; $col <= count($headers); $col++) {
            $w = $widths[$col] ?? 20;
            $colsXml .= '<col min="'.$col.'" max="'.$col.'" width="'.$w.'" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  '.$colsXml.'
  <sheetData>';

        $strIndex = 0;
        // Header Row (r=1)
        $sheetXml .= '<row r="1">';
        for ($c = 0; $c < count($headers); $c++) {
            $colLetter = $this->excelParser->indexToColumnLetter($c);
            $sheetXml .= '<c r="'.$colLetter.'1" t="s"><v>'.$strIndex.'</v></c>';
            $strIndex++;
        }
        $sheetXml .= '</row>';

        // Sample Data Rows (r=2, 3, ...)
        foreach ($sampleRows as $rIdx => $rowCells) {
            $rowNum = $rIdx + 2;
            $sheetXml .= '<row r="'.$rowNum.'">';
            for ($c = 0; $c < count($rowCells); $c++) {
                $colLetter = $this->excelParser->indexToColumnLetter($c);
                $sheetXml .= '<c r="'.$colLetter.$rowNum.'" t="s"><v>'.$strIndex.'</v></c>';
                $strIndex++;
            }
            $sheetXml .= '</row>';
        }

        $sheetXml .= '  </sheetData>
</worksheet>';

        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();
    }

    /**
     * Preview and parse Excel/CSV content via AJAX to auto-fill the assignment creation form.
     */
    public function previewExcel(Request $request)
    {
        $request->validate([
            'excel_file' => ['required', 'file', 'extensions:xlsx,xls,csv,txt', 'max:10240'],
        ], [
            'excel_file.required' => 'Pilih berkas Excel (.xlsx) atau CSV terlebih dahulu.',
            'excel_file.extensions' => 'Format berkas harus berupa .xlsx, .xls, atau .csv.',
            'excel_file.max' => 'Ukuran berkas maksimal 10 MB.',
        ]);

        $file = $request->file('excel_file');
        $ext = $file->getClientOriginalExtension();

        try {
            $parsedRows = $this->excelParser->parse($file->getRealPath(), $ext);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membaca berkas Excel: ' . $e->getMessage(),
            ], 422);
        }

        if (empty($parsedRows)) {
            return response()->json([
                'success' => false,
                'message' => 'Berkas Excel kosong atau struktur kolom tidak sesuai dengan template.',
            ], 422);
        }

        $firstRow = $parsedRows[0];
        $title = trim($firstRow['nama_kegiatan'] ?? '');
        $dipa = trim($firstRow['pembebanan_anggaran'] ?? '');

        $districts = array_values(array_unique(array_filter(array_map(
            fn($r) => trim($r['wilayah_tugas'] ?? '') ?: trim($r['wilayah_asal'] ?? ''),
            $parsedRows
        ))));
        $location = !empty($districts)
            ? 'Kecamatan ' . implode(', ', array_slice($districts, 0, 4)) . (count($districts) > 4 ? ' dll' : '')
            : 'Kabupaten Kolaka Utara';

        $officerSummary = [];
        $sampleCount = 0;

        foreach ($parsedRows as $row) {
            $pName = trim($row['nama_petugas'] ?? '');
            $sName = trim($row['nama_sampel'] ?? '');
            if (!empty($sName)) {
                $sampleCount++;
            }

            if (!empty($pName)) {
                if (!isset($officerSummary[$pName])) {
                    $status = trim($row['status'] ?? '');
                    $role = trim($row['role'] ?? '') ?: trim($row['penugasan'] ?? '');
                    $origin = trim($row['wilayah_asal'] ?? '');
                    $destination = trim($row['wilayah_tugas'] ?? '');
                    $nikRaw = preg_replace('/\.0+$/', '', trim((string) ($row['nik'] ?? ''))) ?? '';
                    $nikClean = ($nikRaw !== '' && $nikRaw !== '-') ? $nikRaw : '';

                    $officerSummary[$pName] = [
                        'name' => $pName,
                        'nik' => $nikClean,
                        'id_sobat' => trim((string) ($row['id_sobat'] ?? '')),
                        'status' => $status,
                        'role' => $role ?: 'PPL',
                        'origin' => $origin,
                        'task' => $role ?: 'Petugas Pendataan Lapangan',
                        'district' => $destination ?: ($origin ?: 'Lasusua'),
                        'gender' => trim($row['jenis_kelamin'] ?? ''),
                        'samples' => 0,
                    ];
                }
                if (!empty($sName)) {
                    $officerSummary[$pName]['samples']++;
                }
            }
        }

        $allOfficers = User::fieldStaff()->get();
        $matchedIds = [];
        $unmatchedOfficers = [];

        foreach ($officerSummary as $name => $info) {
            $matchedUser = $this->findMatchingOfficer(
                $allOfficers,
                (string) $name,
                (string) ($info['nik'] ?? ''),
                (string) ($info['id_sobat'] ?? '')
            );

            if ($matchedUser) {
                $matchedIds[] = $matchedUser->id;
            } else {
                $unmatchedOfficers[] = $name;
            }
        }

        $officerCount = count($officerSummary);
        $message = ($sampleCount > 0)
            ? "Berhasil membaca berkas! Ditemukan kegiatan '{$title}', {$officerCount} petugas, dan {$sampleCount} sampel responden."
            : "Berhasil membaca berkas! Ditemukan {$officerCount} petugas lapangan di " . count($districts) . " wilayah pelaksanaan.";

        return response()->json([
            'success' => true,
            'title' => $title,
            'basis_dipa' => $dipa,
            'location' => $location,
            'districts' => $districts,
            'total_samples' => $sampleCount,
            'officers' => array_values($officerSummary),
            'matched_officer_ids' => array_values(array_unique($matchedIds)),
            'unmatched_officers' => $unmatchedOfficers,
            'message' => $message,
        ]);
    }

    private function normalizePersonName(string $name): string
    {
        return mb_strtolower(preg_replace('/\s+/', ' ', trim($name)) ?? '', 'UTF-8');
    }

    /**
     * Match an officer from Excel prioritizing Name+NIK and exact/normalized Name
     * so copied or swapped NIPs in Excel do not collapse distinct officers.
     */
    private function findMatchingOfficer($allOfficers, string $name, string $nikClean = '', string $idSobat = ''): ?User
    {
        $targetName = $this->normalizePersonName($name);
        $targetNik = preg_replace('/\s+/', '', strtolower(trim($nikClean))) ?? '';
        $targetSobat = trim($idSobat);

        if ($targetName !== '' && $targetNik !== '') {
            $bothMatch = $allOfficers->first(function ($u) use ($targetName, $targetNik) {
                $uNik = $u->nik ? (preg_replace('/\s+/', '', strtolower((string) $u->nik)) ?? '') : '';
                return $uNik === $targetNik && $this->normalizePersonName((string) $u->name) === $targetName;
            });
            if ($bothMatch) {
                return $bothMatch;
            }
        }

        if ($targetName !== '') {
            $nameMatches = $allOfficers->filter(function ($u) use ($targetName) {
                return $this->normalizePersonName((string) $u->name) === $targetName;
            });

            if ($nameMatches->count() === 1) {
                return $nameMatches->first();
            }

            if ($nameMatches->count() > 1) {
                if ($targetNik !== '') {
                    $byNik = $nameMatches->first(fn($u) => $u->nik && (preg_replace('/\s+/', '', strtolower((string) $u->nik)) ?? '') === $targetNik);
                    if ($byNik) {
                        return $byNik;
                    }
                }
                if ($targetSobat !== '') {
                    $bySobat = $nameMatches->firstWhere('sobat_id', $targetSobat);
                    if ($bySobat) {
                        return $bySobat;
                    }
                }
                return $nameMatches->first();
            }

            $alphaTarget = preg_replace('/[^a-z0-9]/', '', $targetName) ?? '';
            if ($alphaTarget !== '') {
                $fuzzyMatches = $allOfficers->filter(function ($u) use ($alphaTarget) {
                    $alphaUser = preg_replace('/[^a-z0-9]/', '', $this->normalizePersonName((string) $u->name)) ?? '';
                    return $alphaUser === $alphaTarget;
                });
                if ($fuzzyMatches->count() === 1) {
                    return $fuzzyMatches->first();
                }
            }
        }

        if ($targetNik !== '') {
            $nikMatch = $allOfficers->first(function ($u) use ($targetNik) {
                return $u->nik && (preg_replace('/\s+/', '', strtolower((string) $u->nik)) ?? '') === $targetNik;
            });
            if ($nikMatch) {
                return $nikMatch;
            }
        }

        if ($targetSobat !== '') {
            $sobatMatch = $allOfficers->firstWhere('sobat_id', $targetSobat);
            if ($sobatMatch) {
                return $sobatMatch;
            }
        }

        return null;
    }

    /**
     * Process parsed Excel/CSV rows and attach officers and respondents to an assignment.
     */
    public function processParsedRowsForAssignment(Assignment $assignment, array $parsedRows): array
    {
        $createdOfficers = 0;
        $assignedOfficers = 0;
        $createdRespondents = 0;
        $allOfficers = User::fieldStaff()->get();

        foreach ($parsedRows as $row) {
            $namaPetugas = trim($row['nama_petugas'] ?? '');
            $nikRaw = preg_replace('/\.0+$/', '', trim((string) ($row['nik'] ?? ''))) ?? '';
            $nikClean = ($nikRaw !== '' && $nikRaw !== '-') ? $nikRaw : '';
            $idSobat = trim((string) ($row['id_sobat'] ?? ''));
            $statusRaw = trim($row['status'] ?? '');
            $roleRaw = trim($row['role'] ?? '');
            $penugasanRaw = trim($row['penugasan'] ?? '');
            $roleInput = $roleRaw ?: $penugasanRaw;
            $wilayahAsal = trim($row['wilayah_asal'] ?? '');
            $wilayahTugas = trim($row['wilayah_tugas'] ?? '');
            $wilayah = $wilayahTugas ?: ($wilayahAsal ?: 'Lasusua');
            $namaSampel = trim($row['nama_sampel'] ?? '');

            if (empty($namaPetugas) && empty($namaSampel)) {
                continue;
            }

            // 1. Find or create officer (prioritize Name+NIK and Name so swapped NIPs never hijack another officer)
            $officer = $this->findMatchingOfficer($allOfficers, $namaPetugas, $nikClean, $idSobat);

            if (!$officer && !empty($namaPetugas)) {
                $slugBase = Str::slug($namaPetugas, '');
                if (empty($slugBase)) {
                    $slugBase = 'petugas' . rand(100, 999);
                }
                $cleanUsername = $slugBase;
                $counter = 1;
                while (User::where('username', $cleanUsername)->exists()) {
                    $cleanUsername = $slugBase . $counter++;
                }

                $cleanEmail = Str::slug($namaPetugas, '.') . '@bps.go.id';
                $emailCounter = 1;
                while (User::where('email', $cleanEmail)->exists()) {
                    $cleanEmail = Str::slug($namaPetugas, '.') . $emailCounter++ . '@bps.go.id';
                }

                $gender = trim($row['jenis_kelamin'] ?? '');
                $genderVal = null;
                if (!empty($gender)) {
                    $genderVal = (stripos($gender, 'p') === 0 || stripos($gender, 'wanita') !== false) ? 'Perempuan' : 'Laki-Laki';
                }

                $isOrganik = false;
                if (!empty($statusRaw)) {
                    $isOrganik = (AssignmentOfficer::canonicalizeMemberType($statusRaw) === AssignmentOfficer::TYPE_ORGANIK);
                } elseif (!empty($roleInput)) {
                    $isOrganik = (
                        stripos($roleInput, 'pml') !== false ||
                        stripos($roleInput, 'pengawas') !== false ||
                        stripos($roleInput, 'pemeriksa') !== false
                    );
                }

                $officer = User::create([
                    'name' => $namaPetugas,
                    'nik' => $nikClean !== '' ? $nikClean : null,
                    'sobat_id' => $idSobat ?: null,
                    'username' => $cleanUsername,
                    'email' => $cleanEmail,
                    'password' => Hash::make('bps7408'),
                    'role' => $isOrganik ? 'pegawai' : 'petugas',
                    'status' => 'active',
                    'district' => $wilayahAsal ?: ($wilayahTugas ?: null),
                    'gender' => $genderVal,
                ]);
                $createdOfficers++;
                $allOfficers->push($officer);
            }

            // 2. Assign officer to assignment
            if ($officer) {
                $canonicalType = AssignmentOfficer::canonicalizeMemberType($statusRaw);

                $resolvedRoles = $roleInput !== ''
                    ? AssignmentOfficer::resolveRolesForRow(
                        !empty($roleRaw) ? [$roleRaw] : null,
                        $roleRaw ?: null,
                        $penugasanRaw,
                        $officer->role,
                        $officer->position
                    )
                    : [];
                $rolesString = !empty($resolvedRoles) ? implode(', ', $resolvedRoles) : null;
                $memberType = $canonicalType ?? AssignmentOfficer::resolveMemberType(
                    null,
                    $roleInput !== '' ? $roleInput : null,
                    $resolvedRoles,
                    $officer->role,
                    $officer->position,
                    $officer->nik
                );

                $resolvedOrigin = $wilayahAsal ?: $officer->resolved_origin_location;
                $resolvedDestination = $wilayahTugas !== '' ? $wilayahTugas : null;

                $link = AssignmentOfficer::firstOrCreate(
                    [
                        'assignment_id' => $assignment->id,
                        'user_id' => $officer->id,
                    ],
                    [
                        'member_type' => $memberType,
                        'origin_location' => $resolvedOrigin,
                        'destination_location' => $resolvedDestination,
                        'specific_task' => $roleInput !== '' ? $roleInput : null,
                        'activity_role' => $rolesString,
                        'activity_roles' => $resolvedRoles,
                        'status' => 'pending',
                    ]
                );
                if ($link->wasRecentlyCreated) {
                    $assignedOfficers++;
                } else {
                    $updates = [];
                    if (!empty($canonicalType)) {
                        $updates['member_type'] = $canonicalType;
                    }
                    if (!empty($wilayahAsal)) {
                        $updates['origin_location'] = $wilayahAsal;
                    } elseif (empty(trim((string) $link->origin_location))) {
                        $updates['origin_location'] = $officer->resolved_origin_location;
                    }
                    if (!empty($wilayahTugas)) {
                        $updates['destination_location'] = $wilayahTugas;
                    }
                    if ($roleInput !== '' && (!empty($roleRaw) || empty($link->activity_roles) || ($link->activity_role === 'PCL' && $resolvedRoles !== ['PCL']))) {
                        $updates['activity_role'] = $rolesString;
                        $updates['activity_roles'] = $resolvedRoles;
                        $updates['specific_task'] = $roleInput;
                    }
                    if (!empty($updates)) {
                        $link->update($updates);
                    }
                }
            }

            // 3. Create Sample Respondent
            if (!empty($namaSampel)) {
                $exists = Respondent::where('assignment_id', $assignment->id)
                    ->where('officer_id', $officer?->id)
                    ->where('name', $namaSampel)
                    ->exists();

                if (!$exists) {
                    Respondent::create([
                        'name' => $namaSampel,
                        'family_head_name' => $namaSampel,
                        'informant_name' => $namaSampel,
                        'agency' => 'Rumah Tangga / KRT',
                        'purpose' => $assignment->title,
                        'district' => $wilayah,
                        'address' => 'Kecamatan ' . $wilayah,
                        'assignment_id' => $assignment->id,
                        'officer_id' => $officer?->id,
                        'respondent_status' => 'Belum Terdata',
                        'progress_status' => 'belum_didata',
                        'input_date' => now()->toDateString(),
                    ]);
                    $createdRespondents++;
                }
            }
        }

        // Update total target respondent if respondents were imported
        $respCount = $assignment->respondents()->count();
        if ($respCount > 0) {
            $assignment->update([
                'target_respondents' => $respCount,
            ]);
        }

        return [
            'officers' => $assignedOfficers,
            'new_officers' => $createdOfficers,
            'respondents' => $createdRespondents,
        ];
    }

    /**
     * Bulk import assignments, officer allocations, and sample respondents from Excel / CSV.
     */
    public function importExcel(Request $request)
    {
        $request->validate([
            'excel_file' => ['required', 'file', 'extensions:xlsx,xls,csv,txt', 'max:10240'],
            'assignment_id' => ['required', 'exists:assignments,id'],
            'schedule_id' => ['required', 'exists:schedules,id'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'st_number' => ['nullable', 'string', 'max:100'],
            'st_date' => ['nullable', 'date'],
        ], [
            'excel_file.required' => 'Pilih berkas Excel (.xlsx) atau CSV yang akan diunggah.',
            'excel_file.extensions' => 'Format berkas harus berupa .xlsx, .xls, atau .csv.',
            'excel_file.max' => 'Ukuran berkas maksimal adalah 10 MB.',
            'assignment_id.required' => 'Pilih kegiatan sensus/survei terlebih dahulu.',
            'assignment_id.exists' => 'Kegiatan yang dipilih tidak valid atau tidak ditemukan.',
            'schedule_id.required' => 'Pilih agenda kegiatan terlebih dahulu.',
            'schedule_id.exists' => 'Agenda yang dipilih tidak valid atau tidak ditemukan.',
            'end_date.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
        ]);

        $file = $request->file('excel_file');
        $ext = $file->getClientOriginalExtension();

        try {
            $parsedRows = $this->excelParser->parse($file->getRealPath(), $ext);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal memproses berkas Excel: ' . $e->getMessage());
        }

        if (empty($parsedRows)) {
            return back()->with('error', 'Berkas Excel kosong atau kolom template tidak sesuai.');
        }

        $startDate = $request->input('start_date') ?: now()->toDateString();
        $endDate = $request->input('end_date') ?: now()->addDays(14)->toDateString();
        $stNumber = trim((string) $request->input('st_number'));
        $stDate = $request->input('st_date');

        $createdAssignments = 0;
        $totalOfficers = 0;
        $totalNewOfficers = 0;
        $totalRespondents = 0;
        $activityTitles = [];

        DB::beginTransaction();
        try {
            $chosenAssignment = null;
            if ($reqAssignmentId = $request->input('assignment_id')) {
                $chosenAssignment = Assignment::find($reqAssignmentId);
            }

            if ($chosenAssignment) {
                // Seluruh baris dialokasikan langsung ke kegiatan yang dipilih
                $counts = $this->processParsedRowsForAssignment($chosenAssignment, $parsedRows);
                $totalOfficers += $counts['officers'];
                $totalNewOfficers += $counts['new_officers'];
                $totalRespondents += $counts['respondents'];
                $activityTitles[] = $chosenAssignment->title;

                if ($scheduleId = $request->input('schedule_id')) {
                    $schedule = Schedule::find($scheduleId);
                    if ($schedule) {
                        $schedule->assignment_id = $chosenAssignment->id;
                        $schedule->save();
                    }
                }
            } else {
                $groupedByActivity = [];
                foreach ($parsedRows as $row) {
                    $actTitle = trim($row['nama_kegiatan'] ?? '') ?: 'Kegiatan Pendataan Lapangan ' . now()->year;
                    $groupedByActivity[$actTitle][] = $row;
                }

                foreach ($groupedByActivity as $title => $rows) {
                    $firstRow = $rows[0];
                    $dipa = trim($firstRow['pembebanan_anggaran'] ?? '') ?: 'DIPA BPS Kabupaten Kolaka Utara';
                    $districts = array_unique(array_filter(array_map(fn($r) => trim($r['wilayah_tugas'] ?? ''), $rows)));
                    $location = !empty($districts)
                        ? 'Kecamatan ' . implode(', ', array_slice($districts, 0, 4)) . (count($districts) > 4 ? ' dll' : '')
                        : 'Kabupaten Kolaka Utara';

                    $assignment = Assignment::firstOrCreate(
                        ['title' => $title],
                        [
                            'description' => 'Kegiatan dan alokasi sampel diimpor secara otomatis dari berkas Excel/Spreadsheet.',
                            'start_date' => $startDate,
                            'end_date' => $endDate,
                            'location' => $location,
                            'basis_dipa' => $dipa,
                            'st_number' => $stNumber ?: null,
                            'st_date' => $stDate ?: null,
                            'basis_st' => $stNumber ? OfficerReport::formatBasisSt($stNumber, $stDate) : null,
                            'target_respondents' => 0,
                            'status' => 'ongoing',
                            'created_by' => Auth::id(),
                        ]
                    );

                    if ($assignment->wasRecentlyCreated) {
                        $createdAssignments++;
                    }

                    $activityTitles[] = $assignment->title;

                    $counts = $this->processParsedRowsForAssignment($assignment, $rows);
                    $totalOfficers += $counts['officers'];
                    $totalNewOfficers += $counts['new_officers'];
                    $totalRespondents += $counts['respondents'];

                    if ($scheduleId = $request->input('schedule_id')) {
                        $schedule = Schedule::find($scheduleId);
                        if ($schedule && !$schedule->assignment_id) {
                            $schedule->assignment_id = $assignment->id;
                            $schedule->save();
                        }
                    }
                }
            }

            DB::commit();

            ActivityLog::log(
                'import',
                'assignment',
                "Administrator mengimpor template Excel: {$totalRespondents} sampel responden, {$totalOfficers} penugasan petugas pada " . implode(', ', array_unique($activityTitles)) . "."
            );

            $msg = $totalRespondents > 0
                ? "Import berhasil! {$totalRespondents} sampel responden & {$totalOfficers} penugasan petugas berhasil dialokasikan."
                : "Import berhasil! {$totalOfficers} penugasan petugas berhasil diproses (Wilayah Asal otomatis ditarik dari Manajemen Pengguna).";
            if ($totalNewOfficers > 0) {
                $msg .= " ({$totalNewOfficers} akun petugas baru otomatis dibuatkan dengan password default: bps7408).";
            }

            return back()->with('success', $msg);

        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Terjadi kesalahan saat memproses data Excel: ' . $e->getMessage());
        }
    }

    /**
     * Global Admin control: Enable or Disable all assignments visibility for Petugas.
     */
    public function toggleGlobalVisibility(Request $request)
    {
        $newState = $request->has('enabled')
            ? $request->boolean('enabled')
            : !Assignment::isGlobalPortalEnabled();

        Assignment::setGlobalPortalEnabled($newState);

        $label = $newState ? 'DIAKTIFKAN' : 'DINONAKTIFKAN';
        ActivityLog::log(
            'toggle_global',
            'assignments',
            "Administrator mengubah status global Penugasan Lapangan menjadi: {$label}."
        );

        $msg = $newState
            ? 'Penugasan Lapangan berhasil DIAKTIFKAN. Penugasan tampil di dashboard petugas sesuai aturan Admin & Periode.'
            : 'Penugasan Lapangan berhasil DINONAKTIFKAN. Seluruh penugasan kini disembunyikan dari dashboard petugas.';

        return back()->with('success', $msg);
    }

    /**
     * Per-assignment Admin toggle: Aktifkan / Nonaktifkan is_enabled_by_admin.
     */
    public function toggleAdminEnabled(Request $request, Assignment $assignment)
    {
        $newState = $request->has('is_enabled_by_admin')
            ? $request->boolean('is_enabled_by_admin')
            : !$assignment->is_enabled_by_admin;

        $assignment->update(['is_enabled_by_admin' => $newState]);

        $statusDesc = $newState ? 'Aktif Manual (Admin)' : 'Nonaktif Manual (Mengikuti Periode)';
        ActivityLog::log(
            'toggle_admin',
            'assignments',
            "Administrator mengubah kontrol manual penugasan '{$assignment->title}' menjadi: {$statusDesc}."
        );

        $msg = $newState
            ? "Penugasan '{$assignment->title}' diaktifkan secara manual (Aktif Manual Admin)."
            : "Aktif manual untuk penugasan '{$assignment->title}' dinonaktifkan. Status tampil mengikuti periode tanggal.";

        return back()->with('success', $msg);
    }

    /**
     * Update assignment period (start_date, end_date) & optional admin flag.
     */
    public function updatePeriod(Request $request, Assignment $assignment)
    {
        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'is_enabled_by_admin' => ['nullable', 'boolean'],
        ], [
            'start_date.required' => 'Tanggal mulai periode penugasan wajib diisi.',
            'end_date.required' => 'Tanggal selesai periode penugasan wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
        ]);

        $payload = [
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
        ];

        if ($request->has('is_enabled_by_admin')) {
            $payload['is_enabled_by_admin'] = $request->boolean('is_enabled_by_admin');
        }

        $assignment->update($payload);

        if ($this->sheetService->isConfigured()) {
            $this->sheetService->update('assignments', $assignment->id, [
                'start_date' => $assignment->start_date->toDateString(),
                'end_date' => $assignment->end_date->toDateString(),
                'updated_at' => now()->toISOString(),
            ]);
        }

        ActivityLog::log(
            'update_period',
            'assignments',
            "Memperbarui periode penugasan '{$assignment->title}' menjadi {$assignment->start_date->format('d/m/Y')} s.d. {$assignment->end_date->format('d/m/Y')}."
        );

        return back()->with('success', "Periode penugasan '{$assignment->title}' berhasil diperbarui!");
    }

    /**
     * Assignment History (Riwayat Penugasan & Log Kontrol Admin/Periode).
     */
    public function history(Request $request)
    {
        $todayStr = now()->toDateString();

        $historyQuery = Assignment::withTrashed()
            ->withCount(['officers', 'respondents'])
            ->with('creator')
            ->where(function ($q) use ($todayStr) {
                $q->whereNotNull('deleted_at')
                  ->orWhere('status', 'completed')
                  ->orWhere('status', 'cancelled')
                  ->orWhereDate('end_date', '<', $todayStr);
            });

        if ($search = $request->input('search')) {
            $historyQuery->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%");
            });
        }

        $historicalAssignments = $historyQuery->latest('end_date')->paginate(10, ['*'], 'history_page')->withQueryString();

        $activityLogs = ActivityLog::with('user')
            ->whereIn('module', ['assignments', 'assignment'])
            ->latest()
            ->paginate(15, ['*'], 'log_page')
            ->withQueryString();

        $globalAssignmentEnabled = Assignment::isGlobalPortalEnabled();

        return view('admin.assignments.history', compact(
            'historicalAssignments',
            'activityLogs',
            'globalAssignmentEnabled'
        ));
    }
}

