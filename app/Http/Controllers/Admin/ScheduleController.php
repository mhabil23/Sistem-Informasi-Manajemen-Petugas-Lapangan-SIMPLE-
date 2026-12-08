<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Assignment;
use App\Models\OfficerReport;
use App\Models\Schedule;
use App\Models\ScheduleOfficer;
use App\Models\User;
use App\Services\GoogleSheetService;
use App\Services\SimpleExcelParser;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use ZipArchive;

class ScheduleController extends Controller
{
    protected GoogleSheetService $sheetService;
    protected SimpleExcelParser $excelParser;

    public function __construct(GoogleSheetService $sheetService, SimpleExcelParser $excelParser)
    {
        $this->sheetService = $sheetService;
        $this->excelParser = $excelParser;
    }

    public function index(Request $request)
    {
        Schedule::syncStatusesByDates();

        $query = Schedule::with(['assignment.assignmentOfficers', 'officer', 'scheduleOfficers.user']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($officerStatus = $request->input('officer_status')) {
            $query->where('officer_status', $officerStatus);
        }

        if ($assignmentId = $request->input('assignment_id')) {
            $query->where('assignment_id', $assignmentId);
        }

        if ($agenda = $request->input('agenda')) {
            $query->where('title', $agenda);
        }

        if ($roleInput = $request->input('officer_role') ?: $request->input('officer_id')) {
            $targetRole = strtoupper(trim(str_replace('role:', '', $roleInput)));
            if ($targetRole === 'PML') {
                // Hanya PML (Pegawai / Pengawas)
                $pmlIds = User::whereIn('role', ['pegawai', 'admin', 'pimpinan'])->pluck('id');
                $query->where(function ($q) use ($pmlIds) {
                    $q->whereIn('officer_id', $pmlIds)
                      ->orWhereHas('scheduleOfficers', function ($sq) {
                          $sq->where('activity_role', 'like', '%PML%');
                      });
                });
            } elseif ($targetRole === 'PPL') {
                // Hanya PPL (Petugas Pendata / Pemetaan Lapangan)
                $pplIds = User::where('role', 'petugas')->pluck('id');
                $query->where(function ($q) use ($pplIds) {
                    $q->whereIn('officer_id', $pplIds)
                      ->orWhereHas('scheduleOfficers', function ($sq) {
                          $sq->where('activity_role', 'like', '%PPL%')
                             ->orWhere('activity_role', 'like', '%PCL%');
                      });
                });
            } elseif ($targetRole === 'PCL') {
                // Hanya PCL (Pencacah Lapangan)
                $pclIds = User::where('role', 'petugas')->where(function ($q) {
                    $q->whereNull('position')
                      ->orWhere(function ($sq) {
                          $sq->where('position', 'not like', '%pemetaan%')
                             ->where('position', 'not like', '%ppl%');
                      });
                })->pluck('id');
                $query->where(function ($q) use ($pclIds) {
                    $q->whereIn('officer_id', $pclIds)
                      ->orWhereHas('scheduleOfficers', function ($sq) {
                          $sq->where('activity_role', 'like', '%PCL%')
                             ->orWhere('activity_role', 'like', '%PPL%');
                      });
                });
            } elseif ($targetRole === 'PETUGAS_LAPANGAN' || $targetRole === 'HANYA_PETUGAS_LAPANGAN') {
                // Hanya Petugas Lapangan (PCL & PPL / role: petugas)
                $fieldOfficerIds = User::where('role', 'petugas')->pluck('id');
                $query->where(function ($q) use ($fieldOfficerIds) {
                    $q->whereIn('officer_id', $fieldOfficerIds)
                      ->orWhereHas('scheduleOfficers', function ($sq) {
                          $sq->whereIn('member_type', ['mitra', 'Mitra']);
                      });
                });
            } elseif ($targetRole === 'PPL_PML' || $targetRole === 'PPL_DAN_PML') {
                // PPL & PML
                $pplPmlIds = User::whereIn('role', ['pegawai', 'petugas', 'admin', 'pimpinan'])->pluck('id');
                $query->where(function ($q) use ($pplPmlIds) {
                    $q->whereIn('officer_id', $pplPmlIds)
                      ->orWhereHas('scheduleOfficers', function ($sq) {
                          $sq->where('activity_role', 'like', '%PPL%')
                             ->orWhere('activity_role', 'like', '%PCL%')
                             ->orWhere('activity_role', 'like', '%PML%');
                      });
                });
            } elseif ($targetRole === 'SELURUH' || $targetRole === 'SELURUH_PETUGAS' || $targetRole === 'ALL') {
                // Seluruh Petugas (tidak membatasi role tertentu / tampilkan semua)
            } elseif (is_numeric($roleInput)) {
                $query->where(function ($q) use ($roleInput) {
                    $q->where('officer_id', $roleInput)
                      ->orWhereHas('scheduleOfficers', function ($sq) use ($roleInput) {
                          $sq->where('user_id', $roleInput);
                      });
                });
            }
        }

        $totalSchedules = Schedule::count();
        $totalUpcoming = Schedule::where('status', 'scheduled')->where('start_time', '>=', now())->count();
        $totalInProgress = Schedule::where('status', 'in_progress')->count();
        $totalCompleted = Schedule::where('status', 'completed')->count();

        $sort = $request->input('sort', 'latest_created');
        match ($sort) {
            'oldest_created' => $query->orderBy('created_at', 'asc')->orderBy('id', 'asc'),
            'start_asc' => $query->orderBy('start_time', 'asc')->orderBy('id', 'desc'),
            'start_desc' => $query->orderBy('start_time', 'desc')->orderBy('id', 'desc'),
            default => $query->orderBy('created_at', 'desc')->orderBy('id', 'desc'),
        };

        $schedules = $query->paginate(10)->withQueryString();

        $assignments = Assignment::orderBy('title')->get();
        $agendaItems = Schedule::select('title', 'assignment_id')->distinct()->orderBy('title')->get();
        $officers = User::fieldStaff()->where('status', 'active')->orderBy('name')->get();
        $assignmentOfficersMap = Assignment::getInvolvedOfficersMap();
        $basisDefaults = OfficerReport::getMasterBasisSettings();

        return view('admin.schedules.index', compact(
            'schedules',
            'totalSchedules',
            'totalUpcoming',
            'totalInProgress',
            'totalCompleted',
            'assignments',
            'agendaItems',
            'officers',
            'assignmentOfficersMap',
            'basisDefaults'
        ));
    }

    private function resolveAssignmentDestinationSummary(?int $assignmentId, array $targetUserIds = []): ?string
    {
        if (!$assignmentId) {
            return null;
        }

        $assignment = Assignment::with('assignmentOfficers')->find($assignmentId);
        if (!$assignment) {
            return null;
        }

        $activeOfficers = $assignment->assignmentOfficers->where('is_active', true);
        if (!empty($targetUserIds)) {
            $normalizedIds = array_map('intval', $targetUserIds);
            $matched = $activeOfficers->filter(fn ($ao) => in_array((int) $ao->user_id, $normalizedIds, true));
            if ($matched->isNotEmpty()) {
                $activeOfficers = $matched;
            }
        }

        $destinations = $activeOfficers
            ->map(fn ($ao) => trim((string) $ao->resolved_destination_location))
            ->filter(fn ($loc) => $loc !== '')
            ->unique(fn ($loc) => strtolower($loc))
            ->values()
            ->all();

        if (!empty($destinations)) {
            return implode(', ', $destinations);
        }

        $asgnLocation = trim((string) ($assignment->location ?? ''));
        return $asgnLocation !== '' ? $asgnLocation : null;
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'assignment_id' => ['nullable', 'exists:assignments,id'],
            'officer_id' => ['nullable', 'exists:users,id'],
            'officer_ids' => ['nullable', 'array'],
            'officer_ids.*' => ['exists:users,id'],
            'officer_group' => ['nullable', 'string'],
            'start_time' => ['required', 'date'],
            'end_time' => ['required', 'date', 'after:start_time'],
            'location' => ['nullable', 'string', 'max:255'],
            'origin_location' => ['nullable', 'string', 'max:255'],
            'destination_location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['scheduled', 'in_progress', 'completed', 'cancelled'])],
            'officer_status' => ['nullable', Rule::in(['active', 'inactive'])],
            'sample_quota' => ['nullable', 'integer', 'min:0'],
            'sample_unit' => ['nullable', 'string', 'max:50'],
            'perjadin_quota' => ['nullable', 'integer', 'min:0', 'max:1'],
            'perjadin_unit' => ['nullable', Rule::in(['OK', 'OP', 'ok', 'op'])],
            'transport_cost' => ['nullable', 'string', 'max:30'],
            'daily_allowance' => ['nullable', 'string', 'max:30'],
            'basis_dipa' => ['nullable', 'string', 'max:1000'],
            'st_number' => ['nullable', 'string', 'max:150'],
            'st_date' => ['nullable', 'date'],
            'basis_st' => ['nullable', 'string', 'max:1000'],
            'sk_number' => ['nullable', 'string', 'max:150'],
            'sk_date' => ['nullable', 'date'],
            'sk_subject' => ['nullable', 'string', 'max:1000'],
            'sk_document_link' => ['nullable', 'string', 'max:500'],
            'kode_MAK' => ['nullable', 'string', 'max:100'],
        ], [
            'title.required' => 'Judul jadwal kegiatan wajib diisi.',
            'start_time.required' => 'Waktu mulai kegiatan wajib diisi.',
            'end_time.required' => 'Waktu selesai kegiatan wajib diisi.',
            'end_time.after' => 'Waktu selesai harus setelah waktu mulai.',
            'perjadin_quota.min' => 'Jumlah perjadin hanya boleh diisi 0 atau 1.',
            'perjadin_quota.max' => 'Jumlah perjadin hanya boleh diisi 0 atau 1. Gunakan tombol Duplikat jika petugas memiliki lebih dari 1 perjadin.',
        ]);

        // Siapkan target petugas sejak awal agar lokasi tujuan dapat di-generate dari Wilayah Tugas Survei & Sensus
        $targetUserIds = [];
        if (!empty($validated['officer_ids'])) {
            $targetUserIds = $validated['officer_ids'];
        } elseif (!empty($validated['officer_id'])) {
            $targetUserIds = [$validated['officer_id']];
        }

        $userRolesMap = [];
        $linkedAssignment = !empty($validated['assignment_id'])
            ? Assignment::with('assignmentOfficers.user')->find($validated['assignment_id'])
            : null;
        if (!empty($validated['officer_group'])) {
            [$groupUserIds, $userRolesMap] = $this->resolveGroupOfficers($linkedAssignment, $validated['officer_group']);
            $targetUserIds = array_merge($targetUserIds, $groupUserIds);
        }
        $targetUserIds = array_values(array_unique(array_filter($targetUserIds)));

        $validated['origin_location'] = !empty($validated['origin_location']) ? trim($validated['origin_location']) : Schedule::ORIGIN_KANTOR_BPS;
        $validated['status'] = Schedule::resolveStatusForDates(
            $validated['start_time'],
            $validated['end_time'],
            $validated['status'] ?? null
        );
        $explicitDest = trim((string) ($validated['destination_location'] ?? ''));
        if ($explicitDest !== '') {
            $validated['destination_location'] = $explicitDest;
        } elseif (!empty($validated['location'])) {
            $validated['destination_location'] = trim((string) $validated['location']);
        } else {
            $validated['destination_location'] = $this->resolveAssignmentDestinationSummary(
                !empty($validated['assignment_id']) ? (int) $validated['assignment_id'] : null,
                $targetUserIds
            ) ?? 'Wilayah Tugas';
        }
        $validated['location'] = $validated['destination_location'] ? ($validated['origin_location'] . ' → ' . $validated['destination_location']) : $validated['origin_location'];

        $validated['officer_status'] = $validated['officer_status'] ?? 'active';
        $validated['sample_quota'] = isset($validated['sample_quota']) ? (int) $validated['sample_quota'] : 0;
        $validated['sample_unit'] = !empty($validated['sample_unit']) ? trim($validated['sample_unit']) : 'Rumah Tangga';
        $validated['perjadin_quota'] = isset($validated['perjadin_quota']) ? (int) $validated['perjadin_quota'] : 1;
        $validated['perjadin_unit'] = !empty($validated['perjadin_unit']) ? strtoupper(trim($validated['perjadin_unit'])) : 'OK';
        $costPayload = $this->resolvePerjadinCostPayload($request, $validated['perjadin_unit']);
        $validated['transport_cost'] = $costPayload['transport_cost'];
        $validated['daily_allowance'] = $costPayload['daily_allowance'];
        $validated['status'] = Schedule::resolveStatusForDates(
            $validated['start_time'],
            $validated['end_time'],
            $validated['status'] ?? null
        );

        if (array_key_exists('basis_dipa', $validated)) {
            $validated['basis_dipa'] = trim((string) ($validated['basis_dipa'] ?? '')) !== ''
                ? trim((string) $validated['basis_dipa'])
                : null;
        }
        if (array_key_exists('sk_number', $validated)) {
            $validated['sk_number'] = trim((string) ($validated['sk_number'] ?? '')) !== ''
                ? trim((string) $validated['sk_number'])
                : null;
        }
        if (array_key_exists('sk_date', $validated)) {
            $validated['sk_date'] = !empty($validated['sk_date']) ? Carbon::parse($validated['sk_date'])->toDateString() : null;
        }
        if (array_key_exists('sk_subject', $validated)) {
            $validated['sk_subject'] = trim((string) ($validated['sk_subject'] ?? '')) !== ''
                ? trim((string) $validated['sk_subject'])
                : null;
        }
        if (array_key_exists('sk_document_link', $validated)) {
            $validated['sk_document_link'] = trim((string) ($validated['sk_document_link'] ?? '')) !== ''
                ? trim((string) $validated['sk_document_link'])
                : null;
        }
        $validated['basis_dipa'] = isset($validated['basis_dipa']) && trim((string) $validated['basis_dipa']) !== ''
            ? trim((string) $validated['basis_dipa'])
            : null;
        $validated['sk_number'] = isset($validated['sk_number']) && trim((string) $validated['sk_number']) !== ''
            ? trim((string) $validated['sk_number'])
            : null;
        $validated['sk_date'] = !empty($validated['sk_date']) ? Carbon::parse($validated['sk_date'])->toDateString() : null;
        $validated['sk_subject'] = isset($validated['sk_subject']) && trim((string) $validated['sk_subject']) !== ''
            ? trim((string) $validated['sk_subject'])
            : null;
        $validated['sk_document_link'] = isset($validated['sk_document_link']) && trim((string) $validated['sk_document_link']) !== ''
            ? trim((string) $validated['sk_document_link'])
            : null;
        $validated['kode_MAK'] = isset($validated['kode_MAK']) && trim((string) $validated['kode_MAK']) !== ''
            ? trim((string) $validated['kode_MAK'])
            : null;

        $schedule = Schedule::create($validated);

        // Sinkronisasi Dasar Pelaksanaan (DIPA & Surat Tugas) ke Kegiatan Terkait
        $basisDipa = trim((string) ($request->input('basis_dipa') ?? ''));
        $stNumber = trim((string) ($request->input('st_number') ?? ''));
        $stDate = $request->input('st_date');
        $basisSt = trim((string) ($request->input('basis_st') ?? ''));

        if ($linkedAssignment && ($basisDipa !== '' || $stNumber !== '' || !empty($stDate) || $basisSt !== '')) {
            $updateData = [];
            if ($basisDipa !== '') $updateData['basis_dipa'] = $basisDipa;
            if ($stNumber !== '') $updateData['st_number'] = $stNumber;
            if (!empty($stDate)) $updateData['st_date'] = $stDate;
            if ($basisSt !== '') $updateData['basis_st'] = $basisSt;
            if (!empty($updateData)) {
                $linkedAssignment->update($updateData);
            }
        }

        // Alokasi otomatis anggota petugas ke jadwal
        foreach ($targetUserIds as $uId) {
            $u = User::find($uId);
            if (!$u) continue;
            $isOrganik = in_array($u->role, ['pegawai', 'admin', 'pimpinan'], true);
            $memberType = $isOrganik ? 'organik' : 'mitra';
            $activityRole = $userRolesMap[$uId] ?? ($isOrganik ? 'PML' : 'PPL');
            ScheduleOfficer::create([
                'schedule_id' => $schedule->id,
                'user_id' => $uId,
                'member_type' => $memberType,
                'activity_role' => $activityRole,
                'sample_quota' => $schedule->sample_quota ?? 0,
                'sample_unit' => $schedule->sample_unit ?? 'Rumah Tangga',
                'perjadin_quota' => $schedule->perjadin_quota ?? 1,
                'perjadin_unit' => $schedule->perjadin_unit ?? 'OK',
                'transport_cost' => $schedule->transport_cost,
                'daily_allowance' => $schedule->daily_allowance,
                'sk_number' => $schedule->sk_number,
                'sk_date' => $schedule->sk_date?->format('Y-m-d'),
                'sk_subject' => $schedule->sk_subject,
                'sk_document_link' => $schedule->sk_document_link,
                'is_active' => true,
            ]);
        }

        if ($this->sheetService->isConfigured()) {
            $this->sheetService->insert('schedules', [
                'id' => $schedule->id,
                'title' => $schedule->title,
                'assignment_id' => $schedule->assignment_id ?? '',
                'officer_id' => $schedule->officer_id ?? '',
                'start_time' => $schedule->start_time->toISOString(),
                'end_time' => $schedule->end_time->toISOString(),
                'location' => $schedule->location,
                'notes' => $schedule->notes ?? '',
                'status' => $schedule->status,
                'officer_status' => $schedule->officer_status ?? 'active',
                'sample_quota' => $schedule->sample_quota ?? 0,
                'sample_unit' => $schedule->sample_unit ?? 'Rumah Tangga',
                'perjadin_quota' => $schedule->perjadin_quota ?? 1,
                'perjadin_unit' => $schedule->perjadin_unit ?? 'OK',
                'created_at' => now()->toISOString(),
                'updated_at' => now()->toISOString(),
            ]);
        }

        ActivityLog::log(
            'create',
            'schedules',
            "Menambahkan jadwal kegiatan: {$schedule->title} di {$schedule->location}."
        );

        return redirect()->route('admin.schedules.index')->with('success', "Jadwal '{$schedule->title}' berhasil dibuat!");
    }

    public function update(Request $request, Schedule $schedule)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'assignment_id' => ['nullable', 'exists:assignments,id'],
            'officer_id' => ['nullable', 'exists:users,id'],
            'start_time' => ['required', 'date'],
            'end_time' => ['required', 'date', 'after:start_time'],
            'location' => ['nullable', 'string', 'max:255'],
            'origin_location' => ['nullable', 'string', 'max:255'],
            'destination_location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['scheduled', 'in_progress', 'completed', 'cancelled'])],
            'officer_status' => ['nullable', Rule::in(['active', 'inactive'])],
            'sample_quota' => ['nullable', 'integer', 'min:0'],
            'sample_unit' => ['nullable', 'string', 'max:50'],
            'perjadin_quota' => ['nullable', 'integer', 'min:0', 'max:1'],
            'perjadin_unit' => ['nullable', Rule::in(['OK', 'OP', 'ok', 'op'])],
            'transport_cost' => ['nullable', 'string', 'max:30'],
            'daily_allowance' => ['nullable', 'string', 'max:30'],
            'basis_dipa' => ['nullable', 'string', 'max:1000'],
            'sk_number' => ['nullable', 'string', 'max:150'],
            'sk_date' => ['nullable', 'date'],
            'sk_subject' => ['nullable', 'string', 'max:1000'],
            'sk_document_link' => ['nullable', 'string', 'max:500'],
            'kode_MAK' => ['nullable', 'string', 'max:100'],
        ], [
            'perjadin_quota.min' => 'Jumlah perjadin hanya boleh diisi 0 atau 1.',
            'perjadin_quota.max' => 'Jumlah perjadin hanya boleh diisi 0 atau 1. Gunakan tombol Duplikat jika petugas memiliki lebih dari 1 perjadin.',
        ]);

        if (!empty($validated['origin_location']) || array_key_exists('destination_location', $validated)) {
            $orig = !empty($validated['origin_location']) ? trim($validated['origin_location']) : ($schedule->origin_location ?: 'Kantor BPS Kabupaten Kolaka Utara');
            $targetAssignmentId = array_key_exists('assignment_id', $validated)
                ? (!empty($validated['assignment_id']) ? (int) $validated['assignment_id'] : null)
                : ($schedule->assignment_id ? (int) $schedule->assignment_id : null);

            if (array_key_exists('destination_location', $validated)) {
                $explicitDest = trim((string) ($validated['destination_location'] ?? ''));
                $dest = $explicitDest !== ''
                    ? $explicitDest
                    : ($this->resolveAssignmentDestinationSummary($targetAssignmentId) ?? ($validated['location'] ?? 'Wilayah Tugas'));
            } elseif (Schedule::isPlaceholderDestination($schedule->destination_location) || ($targetAssignmentId && $targetAssignmentId !== (int) $schedule->assignment_id)) {
                $dest = $this->resolveAssignmentDestinationSummary($targetAssignmentId) ?? ($schedule->destination_location ?: 'Wilayah Tugas');
            } else {
                $dest = $schedule->destination_location ?: ($validated['location'] ?? 'Wilayah Tugas');
            }

            $validated['origin_location'] = $orig;
            $validated['destination_location'] = $dest;
            $validated['location'] = $dest ? ($orig . ' → ' . $dest) : $orig;
        }

        $validated['officer_status'] = $validated['officer_status'] ?? 'active';
        $validated['sample_quota'] = isset($validated['sample_quota']) ? (int) $validated['sample_quota'] : ($schedule->sample_quota ?? 0);
        $validated['sample_unit'] = !empty($validated['sample_unit']) ? trim($validated['sample_unit']) : ($schedule->sample_unit ?? 'Rumah Tangga');
        $validated['perjadin_quota'] = isset($validated['perjadin_quota']) ? (int) $validated['perjadin_quota'] : ($schedule->perjadin_quota ?? 1);
        $validated['perjadin_unit'] = !empty($validated['perjadin_unit']) ? strtoupper(trim($validated['perjadin_unit'])) : ($schedule->perjadin_unit ?? 'OK');
        $costPayload = $this->resolvePerjadinCostPayload($request, $validated['perjadin_unit'], $schedule);
        $validated['transport_cost'] = $costPayload['transport_cost'];
        $validated['daily_allowance'] = $costPayload['daily_allowance'];
        $validated['status'] = Schedule::resolveStatusForDates(
            $validated['start_time'],
            $validated['end_time'],
            $validated['status'] ?? null
        );

        if (array_key_exists('basis_dipa', $validated)) {
            $validated['basis_dipa'] = trim((string) ($validated['basis_dipa'] ?? '')) !== ''
                ? trim((string) $validated['basis_dipa'])
                : null;
        }
        if (array_key_exists('sk_number', $validated)) {
            $validated['sk_number'] = trim((string) ($validated['sk_number'] ?? '')) !== ''
                ? trim((string) $validated['sk_number'])
                : null;
        }
        if (array_key_exists('sk_date', $validated)) {
            $validated['sk_date'] = !empty($validated['sk_date']) ? Carbon::parse($validated['sk_date'])->toDateString() : null;
        }
        if (array_key_exists('sk_subject', $validated)) {
            $validated['sk_subject'] = trim((string) ($validated['sk_subject'] ?? '')) !== ''
                ? trim((string) $validated['sk_subject'])
                : null;
        }
        if (array_key_exists('sk_document_link', $validated)) {
            $validated['sk_document_link'] = trim((string) ($validated['sk_document_link'] ?? '')) !== ''
                ? trim((string) $validated['sk_document_link'])
                : null;
        }
        if (array_key_exists('kode_MAK', $validated)) {
            $validated['kode_MAK'] = trim((string) ($validated['kode_MAK'] ?? '')) !== ''
                ? trim((string) $validated['kode_MAK'])
                : null;
        }

        $schedule->update($validated);

        $syncedCount = 0;
        if ($request->boolean('sync_to_officers')) {
            $syncedCount = $schedule->scheduleOfficers()->update([
                'sample_quota' => $validated['sample_quota'],
                'sample_unit' => $validated['sample_unit'],
                'perjadin_quota' => $validated['perjadin_quota'],
                'perjadin_unit' => $validated['perjadin_unit'],
                'transport_cost' => $validated['transport_cost'],
                'daily_allowance' => $validated['daily_allowance'],
                'updated_at' => now(),
            ]);
        }

        if ($this->sheetService->isConfigured()) {
            $this->sheetService->update('schedules', $schedule->id, [
                'title' => $schedule->title,
                'assignment_id' => $schedule->assignment_id ?? '',
                'officer_id' => $schedule->officer_id ?? '',
                'start_time' => $schedule->start_time->toISOString(),
                'end_time' => $schedule->end_time->toISOString(),
                'location' => $schedule->location,
                'notes' => $schedule->notes ?? '',
                'status' => $schedule->status,
                'officer_status' => $schedule->officer_status ?? 'active',
                'sample_quota' => $schedule->sample_quota ?? 0,
                'sample_unit' => $schedule->sample_unit ?? 'Rumah Tangga',
                'perjadin_quota' => $schedule->perjadin_quota ?? 1,
                'perjadin_unit' => $schedule->perjadin_unit ?? 'OK',
                'updated_at' => now()->toISOString(),
            ]);
        }

        ActivityLog::log(
            'update',
            'schedules',
            "Memperbarui jadwal kegiatan: {$schedule->title}" . ($syncedCount > 0 ? " dan menyinkronkan jatah ke {$syncedCount} petugas." : ".")
        );

        $msg = "Jadwal '{$schedule->title}' berhasil diperbarui" . ($syncedCount > 0 ? " dan jatah sampel/perjadin berhasil disinkronkan ke {$syncedCount} petugas!" : "!");
        return back()->with('success', $msg);
    }

    public function show(Schedule $schedule)
    {
        Schedule::syncStatusesByDates();
        $schedule->refresh();

        $schedule->load(['assignment.assignmentOfficers.user', 'scheduleOfficers.user', 'officer']);

        // Auto-seed if legacy schedule had officer_id but no scheduleOfficers yet
        if ($schedule->officer_id && $schedule->scheduleOfficers->isEmpty()) {
            $user = User::find($schedule->officer_id);
            if ($user) {
                $memberType = in_array($user->role, ['pegawai', 'admin', 'pimpinan']) ? 'organik' : 'mitra';
                $activityRole = ($user->field_role === 'PML') ? 'PML' : 'PPL';
                ScheduleOfficer::updateOrInsert(
                    ['schedule_id' => $schedule->id, 'user_id' => $user->id],
                    [
                        'member_type' => $memberType,
                        'activity_role' => $activityRole,
                        'sample_quota' => $schedule->sample_quota ?? 0,
                        'sample_unit' => $schedule->sample_unit ?? 'Rumah Tangga',
                        'perjadin_quota' => $schedule->perjadin_quota ?? 1,
                        'perjadin_unit' => $schedule->perjadin_unit ?? 'OK',
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
                $schedule->load('scheduleOfficers.user');
            }
        }

        $assignments = Assignment::orderBy('title')->get();
        $officers = User::fieldStaff()->where('status', 'active')->orderBy('name')->get();
        $organikOfficers = User::whereIn('role', ['pegawai', 'admin', 'pimpinan'])
            ->where('status', 'active')
            ->orderBy('name')
            ->get();
        $assignmentOfficersMap = Assignment::getInvolvedOfficersMap();

        // Hitung estimasi jumlah petugas per kelompok role (PPL, PML, Pengawas Kab.) dan sisa yang belum masuk jadwal
        $existingScheduleUserIds = $schedule->scheduleOfficers->pluck('user_id')->map(fn($id) => (int) $id)->toArray();
        $asgn = $schedule->assignment;
        $pplCount = 0;
        $pmlCount = 0;
        $pengawasCount = 0;
        $unassignedRoleCount = 0;
        $totalGroupCount = 0;
        $pplRemaining = 0;
        $pmlRemaining = 0;
        $pengawasRemaining = 0;
        $totalRemaining = 0;
        $fromMaster = false;

        if ($asgn && $asgn->assignmentOfficers->isNotEmpty()) {
            foreach ($asgn->assignmentOfficers as $ao) {
                if (!$ao->is_active || !$ao->user) continue;
                $rolesUpper = array_map('strtoupper', $ao->roles_list);
                $roleText = strtoupper(($ao->activity_role ?? '') . ' ' . implode(' ', $rolesUpper) . ' ' . ($ao->specific_task ?? ''));

                $isExplicitPpl = in_array('PPL', $rolesUpper, true) || in_array('PCL', $rolesUpper, true);
                $isExplicitPml = in_array('PML', $rolesUpper, true);
                $isExplicitPengawas = in_array('PENGAWAS KABUPATEN', $rolesUpper, true) || in_array('PSMS', $rolesUpper, true);

                if (!$isExplicitPpl && !$isExplicitPml && !$isExplicitPengawas) {
                    if (trim((string) ($ao->activity_role ?? '')) === '') {
                        $unassignedRoleCount++;
                    } else {
                        $isExplicitPpl = str_contains($roleText, 'PPL') || str_contains($roleText, 'PCL') || str_contains($roleText, 'PENDATA') || str_contains($roleText, 'PENCACAH');
                        $isExplicitPengawas = str_contains($roleText, 'PENGAWAS KABUPATEN');
                        $isExplicitPml = !$isExplicitPengawas && (str_contains($roleText, 'PML') || str_contains($roleText, 'PENGAWAS') || str_contains($roleText, 'PEMERIKSA'));
                        if (!$isExplicitPpl && !$isExplicitPml && !$isExplicitPengawas) {
                            $unassignedRoleCount++;
                        }
                    }
                }

                $isInSchedule = in_array((int) $ao->user_id, $existingScheduleUserIds, true);

                if ($isExplicitPpl) {
                    $pplCount++;
                    if (!$isInSchedule) $pplRemaining++;
                }
                if ($isExplicitPml) {
                    $pmlCount++;
                    if (!$isInSchedule) $pmlRemaining++;
                }
                if ($isExplicitPengawas) {
                    $pengawasCount++;
                    if (!$isInSchedule) $pengawasRemaining++;
                }
                $totalGroupCount++;
                if (!$isInSchedule) $totalRemaining++;
            }
        } else {
            // Jika kegiatan belum memiliki alokasi petugas, hitung dari master pengguna aktif
            $fromMaster = true;
            $pplUsers = User::where('role', 'petugas')->where('status', 'active')->pluck('id')->map(fn($id) => (int) $id)->toArray();
            $pmlUsers = User::whereIn('role', ['pegawai', 'admin'])->where('status', 'active')->pluck('id')->map(fn($id) => (int) $id)->toArray();

            $pplCount = count($pplUsers);
            $pmlCount = count($pmlUsers);
            $pengawasCount = $pmlCount;
            $totalGroupCount = $pplCount + $pmlCount;

            $pplRemaining = count(array_diff($pplUsers, $existingScheduleUserIds));
            $pmlRemaining = count(array_diff($pmlUsers, $existingScheduleUserIds));
            $pengawasRemaining = $pmlRemaining;
            $totalRemaining = $pplRemaining + $pmlRemaining;
        }

        $groupCounts = [
            'ppl' => $pplCount,
            'pml' => $pmlCount,
            'pengawas' => $pengawasCount,
            'unassigned_roles' => $unassignedRoleCount,
            'total' => $totalGroupCount,
            'ppl_remaining' => $pplRemaining,
            'pml_remaining' => $pmlRemaining,
            'pengawas_remaining' => $pengawasRemaining,
            'ppl_pml_remaining' => $pplRemaining + $pmlRemaining,
            'total_remaining' => $totalRemaining,
            'from_master' => $fromMaster,
        ];

        return view('admin.schedules.show', compact('schedule', 'assignments', 'officers', 'organikOfficers', 'assignmentOfficersMap', 'groupCounts'));
    }

    /**
     * Resolve user IDs and role mapping for a target officer group ('all_ppl', 'all_pml', 'all_pengawas', 'ppl_pml', 'all_officers').
     *
     * @return array{0: array<int, int>, 1: array<int, string>}
     */
    private function resolveGroupOfficers(?Assignment $assignment, string $group): array
    {
        $group = strtolower(trim($group));
        $targetUserIds = [];
        $userRolesMap = [];

        if ($assignment) {
            $assignment->loadMissing('assignmentOfficers.user');
        }

        if ($assignment && $assignment->assignmentOfficers->isNotEmpty()) {
            foreach ($assignment->assignmentOfficers as $ao) {
                if (!$ao->is_active || !$ao->user) {
                    continue;
                }

                $rolesList = $ao->roles_list;
                $rolesUpper = array_map('strtoupper', $rolesList);
                $roleText = strtoupper(($ao->activity_role ?? '') . ' ' . implode(' ', $rolesList) . ' ' . ($ao->specific_task ?? ''));

                $isExplicitPpl = in_array('PPL', $rolesUpper, true) || in_array('PCL', $rolesUpper, true);
                $isExplicitPml = in_array('PML', $rolesUpper, true);
                $isExplicitPengawas = in_array('PENGAWAS KABUPATEN', $rolesUpper, true) || in_array('PSMS', $rolesUpper, true);

                if (!$isExplicitPpl && !$isExplicitPml && !$isExplicitPengawas) {
                    if (trim((string) ($ao->activity_role ?? '')) === '') {
                        $unassignedRoleCount++;
                    } else {
                        $isExplicitPpl = str_contains($roleText, 'PPL') || str_contains($roleText, 'PCL') || str_contains($roleText, 'PENDATA') || str_contains($roleText, 'PENCACAH');
                        $isExplicitPengawas = str_contains($roleText, 'PENGAWAS KABUPATEN');
                        $isExplicitPml = !$isExplicitPengawas && (str_contains($roleText, 'PML') || str_contains($roleText, 'PENGAWAS') || str_contains($roleText, 'PEMERIKSA'));
                        if (!$isExplicitPpl && !$isExplicitPml && !$isExplicitPengawas) {
                            $unassignedRoleCount++;
                        }
                    }
                }

                if ($group === 'all_ppl' && $isExplicitPpl) {
                    $targetUserIds[] = $ao->user_id;
                    $userRolesMap[$ao->user_id] = 'PPL';
                } elseif ($group === 'all_pml' && $isExplicitPml) {
                    $targetUserIds[] = $ao->user_id;
                    $userRolesMap[$ao->user_id] = 'PML';
                } elseif ($group === 'all_pengawas' && $isExplicitPengawas) {
                    $targetUserIds[] = $ao->user_id;
                    $userRolesMap[$ao->user_id] = 'Pengawas Kabupaten';
                } elseif ($group === 'ppl_pml' && ($isExplicitPpl || $isExplicitPml)) {
                    $targetUserIds[] = $ao->user_id;
                    $userRolesMap[$ao->user_id] = $isExplicitPml ? 'PML' : 'PPL';
                } elseif ($group === 'all_officers') {
                    $targetUserIds[] = $ao->user_id;
                    $userRolesMap[$ao->user_id] = $rolesList[0] ?? ($isExplicitPengawas ? 'Pengawas Kabupaten' : ($isExplicitPml ? 'PML' : 'PPL'));
                }
            }
        }

        if (empty($targetUserIds)) {
            $query = User::where('status', 'active');
            if ($group === 'all_ppl') {
                $query->where('role', 'petugas');
            } elseif ($group === 'all_pml' || $group === 'all_pengawas') {
                $query->whereIn('role', ['pegawai', 'admin']);
            } else {
                $query->whereIn('role', ['petugas', 'pegawai', 'admin']);
            }
            $fallbackUsers = $query->get();

            foreach ($fallbackUsers as $fu) {
                $targetUserIds[] = $fu->id;
                $isPegawai = in_array($fu->role, ['pegawai', 'admin', 'pimpinan'], true);
                $roleLabel = $group === 'all_pengawas' ? 'Pengawas Kabupaten' : ($isPegawai ? 'PML' : 'PPL');
                $userRolesMap[$fu->id] = $roleLabel;

                if ($assignment) {
                    \App\Models\AssignmentOfficer::firstOrCreate(
                        ['assignment_id' => $assignment->id, 'user_id' => $fu->id],
                        [
                            'member_type' => $isPegawai ? 'Organik' : 'Mitra',
                            'activity_role' => $roleLabel,
                            'activity_roles' => [$roleLabel],
                            'is_active' => true,
                            'status' => 'pending',
                            'specific_task' => $roleLabel === 'Pengawas Kabupaten'
                                ? 'Pengawas Kabupaten'
                                : ($isPegawai ? 'Pemeriksa / Pengawas Lapangan' : 'Petugas Pendata Lapangan'),
                        ]
                    );
                }
            }
        }

        return [array_unique(array_filter($targetUserIds)), $userRolesMap];
    }

    /**
     * Tambah petugas ke jadwal (dukungan Tarik Cepat PPL / PML / Pengawas / PPL+PML / Semua Petugas / Satuan Organik)
     */
    public function addOfficers(Request $request, Schedule $schedule)
    {
        $validated = $request->validate([
            'officer_mode' => ['required', 'string', Rule::in(['group', 'specific'])],
            'officer_group' => ['nullable', 'string', Rule::in(['all_ppl', 'all_pml', 'all_pengawas', 'ppl_pml', 'all_officers'])],
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['exists:users,id'],
            'user_id' => ['nullable', 'exists:users,id'],
            'sample_quota' => ['nullable', 'integer', 'min:0'],
            'sample_unit' => ['nullable', 'string', 'max:50'],
            'perjadin_quota' => ['nullable', 'integer', 'min:0', 'max:1'],
            'perjadin_unit' => ['nullable', Rule::in(['OK', 'OP', 'ok', 'op'])],
            'transport_cost' => ['nullable', 'string', 'max:30'],
            'daily_allowance' => ['nullable', 'string', 'max:30'],
            'execution_date' => ['nullable', 'date'],
            'destination_location' => ['nullable', 'string', 'max:255'],
        ], [
            'perjadin_quota.min' => 'Jumlah perjadin hanya boleh diisi 0 atau 1.',
            'perjadin_quota.max' => 'Jumlah perjadin hanya boleh diisi 0 atau 1. Gunakan tombol Duplikat jika petugas memiliki lebih dari 1 perjadin.',
        ]);

        $sampleQuota = isset($validated['sample_quota']) ? (int) $validated['sample_quota'] : ($schedule->sample_quota ?? 0);
        $sampleUnit = !empty($validated['sample_unit']) ? trim($validated['sample_unit']) : ($schedule->sample_unit ?? 'Rumah Tangga');
        $perjadinQuota = isset($validated['perjadin_quota']) ? (int) $validated['perjadin_quota'] : ($schedule->perjadin_quota ?? 1);
        $perjadinUnit = !empty($validated['perjadin_unit']) ? strtoupper(trim($validated['perjadin_unit'])) : ($schedule->perjadin_unit ?? 'OK');
        $costPayload = $this->resolvePerjadinCostPayload($request, $perjadinUnit, $schedule);
        $execDate = !empty($validated['execution_date']) ? Carbon::parse($validated['execution_date'])->toDateString() : null;
        $destLoc = !empty($validated['destination_location']) ? trim($validated['destination_location']) : null;

        $targetUserIds = [];
        $userRolesMap = [];

        if ($validated['officer_mode'] === 'group' && !empty($validated['officer_group'])) {
            if (!$schedule->assignment) {
                return back()->with('error', 'Jadwal ini belum terikat dengan kegiatan spesifik untuk penarikan kelompok role.');
            }
            $assignment = $schedule->assignment()->with('assignmentOfficers.user')->first();
            [$targetUserIds, $userRolesMap] = $this->resolveGroupOfficers($assignment, $validated['officer_group']);
        } else {
            if (!empty($validated['user_ids'])) {
                $targetUserIds = $validated['user_ids'];
            } elseif (!empty($validated['user_id'])) {
                $targetUserIds = [$validated['user_id']];
            }
        }

        $targetUserIds = array_unique(array_filter($targetUserIds));
        if (empty($targetUserIds)) {
            return back()->with('error', 'Tidak ada petugas yang dipilih atau ditemukan untuk ditambahkan ke jadwal.');
        }

        $addedCount = 0;
        foreach ($targetUserIds as $uId) {
            $user = User::find($uId);
            if (!$user) continue;
            $isOrganik = in_array($user->role, ['pegawai', 'admin', 'pimpinan'], true);
            $memberType = $isOrganik ? 'organik' : 'mitra';
            $activityRole = $userRolesMap[$uId] ?? ($isOrganik ? 'PML' : 'PPL');

            $existingRow = ScheduleOfficer::where('schedule_id', $schedule->id)
                ->where('user_id', $uId)
                ->orderBy('id')
                ->first();

            $payload = [
                'member_type' => $memberType,
                'activity_role' => $activityRole,
                'sample_quota' => $sampleQuota,
                'sample_unit' => $sampleUnit,
                'perjadin_quota' => $perjadinQuota,
                'perjadin_unit' => $perjadinUnit,
                'transport_cost' => $costPayload['transport_cost'],
                'daily_allowance' => $costPayload['daily_allowance'],
                'execution_date' => $execDate,
                'destination_location' => $destLoc,
                'sk_number' => $schedule->sk_number,
                'sk_date' => $schedule->sk_date?->format('Y-m-d'),
                'sk_subject' => $schedule->sk_subject,
                'sk_document_link' => $schedule->sk_document_link,
                'is_active' => true,
            ];

            if ($existingRow) {
                $existingRow->update($payload);
            } else {
                ScheduleOfficer::create(array_merge([
                    'schedule_id' => $schedule->id,
                    'user_id' => $uId,
                ], $payload));
            }
            $addedCount++;
        }

        ActivityLog::log(
            'create',
            'schedules',
            "Menambahkan {$addedCount} petugas pada jadwal {$schedule->title}."
        );

        return back()->with('success', "Berhasil menambahkan {$addedCount} petugas pada jadwal '{$schedule->title}'!");
    }

    /**
     * Edit / Nol-kan Jatah Petugas pada Jadwal (misal pegawai organik batal turun lapangan)
     */
    public function updateOfficerQuota(Request $request, Schedule $schedule, ScheduleOfficer $scheduleOfficer)
    {
        abort_if((int) $scheduleOfficer->schedule_id !== (int) $schedule->id, 404);

        $validated = $request->validate([
            'execution_date' => ['nullable', 'date'],
            'sample_quota' => ['required', 'integer', 'min:0'],
            'sample_unit' => ['nullable', 'string', 'max:50'],
            'perjadin_quota' => ['required', 'integer', 'min:0', 'max:1'],
            'perjadin_unit' => ['required', Rule::in(['OK', 'OP', 'ok', 'op'])],
            'transport_cost' => ['nullable', 'string', 'max:30'],
            'daily_allowance' => ['nullable', 'string', 'max:30'],
            'destination_location' => ['nullable', 'string', 'max:255'],
            'st_number' => ['nullable', 'string', 'max:150'],
            'st_date' => ['nullable', 'date'],
            'st_subject' => ['nullable', 'string', 'max:1000'],
            'st_document_link' => ['nullable', 'string', 'max:500'],
            'sk_number' => ['nullable', 'string', 'max:150'],
            'sk_date' => ['nullable', 'date'],
            'sk_subject' => ['nullable', 'string', 'max:1000'],
            'sk_document_link' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'perjadin_quota.min' => 'Jumlah perjadin hanya boleh diisi 0 atau 1.',
            'perjadin_quota.max' => 'Jumlah perjadin hanya boleh diisi 0 atau 1. Gunakan tombol Duplikat jika petugas memiliki lebih dari 1 perjadin.',
        ]);

        $perjadinUnit = strtoupper(trim($validated['perjadin_unit']));
        $costPayload = $this->resolvePerjadinCostPayload($request, $perjadinUnit);

        $updateData = [
            'execution_date' => !empty($validated['execution_date']) ? Carbon::parse($validated['execution_date'])->toDateString() : null,
            'sample_quota' => (int) $validated['sample_quota'],
            'sample_unit' => !empty($validated['sample_unit']) ? trim($validated['sample_unit']) : ($scheduleOfficer->sample_unit ?? 'Rumah Tangga'),
            'perjadin_quota' => (int) $validated['perjadin_quota'],
            'perjadin_unit' => $perjadinUnit,
            'transport_cost' => $costPayload['transport_cost'],
            'daily_allowance' => $costPayload['daily_allowance'],
            'destination_location' => isset($validated['destination_location']) && trim((string) $validated['destination_location']) !== ''
                ? trim((string) $validated['destination_location'])
                : null,
            'st_number' => isset($validated['st_number']) && trim((string) $validated['st_number']) !== ''
                ? trim((string) $validated['st_number'])
                : null,
            'st_date' => !empty($validated['st_date']) ? Carbon::parse($validated['st_date'])->toDateString() : null,
            'st_subject' => isset($validated['st_subject']) && trim((string) $validated['st_subject']) !== ''
                ? trim((string) $validated['st_subject'])
                : null,
            'st_document_link' => isset($validated['st_document_link']) && trim((string) $validated['st_document_link']) !== ''
                ? trim((string) $validated['st_document_link'])
                : null,
            'is_active' => $request->has('is_active') ? (bool) $request->input('is_active') : $scheduleOfficer->is_active,
        ];

        if ($request->exists('sk_number')) {
            $updateData['sk_number'] = isset($validated['sk_number']) && trim((string) $validated['sk_number']) !== ''
                ? trim((string) $validated['sk_number'])
                : null;
        }
        if ($request->exists('sk_date')) {
            $updateData['sk_date'] = !empty($validated['sk_date']) ? Carbon::parse($validated['sk_date'])->toDateString() : null;
        }
        if ($request->exists('sk_subject')) {
            $updateData['sk_subject'] = isset($validated['sk_subject']) && trim((string) $validated['sk_subject']) !== ''
                ? trim((string) $validated['sk_subject'])
                : null;
        }
        if ($request->exists('sk_document_link')) {
            $updateData['sk_document_link'] = isset($validated['sk_document_link']) && trim((string) $validated['sk_document_link']) !== ''
                ? trim((string) $validated['sk_document_link'])
                : null;
        }

        if ($request->exists('notes')) {
            $updateData['notes'] = $validated['notes'];
        }

        $scheduleOfficer->update($updateData);
        $this->syncScheduleOfficerStToReports($schedule, (int) $scheduleOfficer->user_id);

        $officerName = $scheduleOfficer->user?->name ?? 'Petugas';
        $statusMsg = $scheduleOfficer->isZeroQuota()
            ? "Jatah petugas {$officerName} berhasil dinolkan (0) karena batal turun lapangan."
            : "Alokasi jatah petugas {$officerName} berhasil diperbarui.";

        ActivityLog::log(
            'update',
            'schedules',
            "Memperbarui alokasi jatah petugas {$officerName} pada jadwal {$schedule->title} (Sampel: {$scheduleOfficer->sample_quota}, Perjadin: {$scheduleOfficer->perjadin_quota})."
        );

        return back()->with('success', $statusMsg);
    }

    /**
     * Duplikat baris alokasi petugas pada Detail Jadwal Kegiatan (mis. petugas punya 2 perjadin 0/2).
     */
    public function duplicateOfficer(Schedule $schedule, ScheduleOfficer $scheduleOfficer)
    {
        abort_if((int) $scheduleOfficer->schedule_id !== (int) $schedule->id, 404);

        $replica = $scheduleOfficer->replicate();
        $replica->schedule_id = $schedule->id;
        $replica->perjadin_quota = max(1, (int) ($scheduleOfficer->perjadin_quota ?? 1));
        $replica->is_active = true;
        $replica->save();

        $officerName = $scheduleOfficer->user?->name ?? 'Petugas';
        ActivityLog::log(
            'create',
            'schedules',
            "Menduplikat alokasi perjadin petugas {$officerName} pada jadwal {$schedule->title}."
        );

        return back()->with('success', "Alokasi perjadin untuk {$officerName} berhasil diduplikat dan otomatis terhubung ke jatah perjadin petugas!");
    }

    /**
     * Toggle status aktif petugas pada jadwal
     */
    public function toggleOfficerActive(Schedule $schedule, ScheduleOfficer $scheduleOfficer)
    {
        $newStatus = !$scheduleOfficer->is_active;
        $scheduleOfficer->update(['is_active' => $newStatus]);

        $statusLabel = $newStatus ? 'diaktifkan' : 'dinonaktifkan';

        ActivityLog::log(
            'update',
            'schedules',
            "Status penugasan petugas {$scheduleOfficer->user->name} pada jadwal {$schedule->title} {$statusLabel}."
        );

        return back()->with('success', "Petugas {$scheduleOfficer->user->name} berhasil {$statusLabel} pada agenda ini.");
    }

    /**
     * Hapus petugas dari jadwal
     */
    public function removeOfficer(Schedule $schedule, ScheduleOfficer $scheduleOfficer)
    {
        $officerName = $scheduleOfficer->user ? $scheduleOfficer->user->name : 'Petugas';
        $scheduleOfficer->delete();

        ActivityLog::log(
            'delete',
            'schedules',
            "Menghapus petugas {$officerName} dari jadwal {$schedule->title}."
        );

        return back()->with('success', "Petugas {$officerName} berhasil dihapus dari jadwal ini.");
    }

    public function duplicate(Schedule $schedule)
    {
        $schedule->loadMissing('scheduleOfficers');

        $duplicated = DB::transaction(function () use ($schedule) {
            $newSchedule = $schedule->replicate();
            $newSchedule->title = \Illuminate\Support\Str::limit($schedule->title, 240, '') . ' (Duplikat)';
            $newSchedule->status = 'scheduled';
            $newSchedule->save();

            foreach ($schedule->scheduleOfficers as $officer) {
                $newOfficer = $officer->replicate();
                $newOfficer->schedule_id = $newSchedule->id;
                $newOfficer->save();
            }

            return $newSchedule;
        });

        $this->syncScheduleOfficerStToReports($schedule);

        ActivityLog::log(
            'create',
            'schedules',
            "Menduplikat jadwal kegiatan '{$schedule->title}' menjadi '{$duplicated->title}'."
        );

        return back()->with('success', "Jadwal '{$schedule->title}' berhasil diduplikat beserta alokasi petugasnya!");
    }

    private function resolvePerjadinCostPayload(Request $request, ?string $unit, ?Schedule $fallback = null): array
    {
        $transportRaw = $request->exists('transport_cost')
            ? $request->input('transport_cost')
            : $fallback?->transport_cost;
        $dailyRaw = $request->exists('daily_allowance')
            ? $request->input('daily_allowance')
            : $fallback?->daily_allowance;

        return Schedule::normalizePerjadinCosts($unit, $transportRaw, $dailyRaw);
    }

    public function destroy(Schedule $schedule)
    {
        $title = $schedule->title;
        $id = $schedule->id;

        DB::transaction(function () use ($schedule) {
            $schedule->scheduleOfficers()->delete();
            $schedule->forceDelete();
        });

        if ($this->sheetService->isConfigured()) {
            $this->sheetService->delete('schedules', $id, true);
        }

        ActivityLog::log(
            'delete',
            'schedules',
            "Menghapus permanen jadwal kegiatan: {$title}."
        );

        return back()->with('success', "Jadwal '{$title}' berhasil dihapus permanen.");
    }

    /**
     * Export Excel (.xlsx) Daftar Petugas & Alokasi Jatah Lapangan pada Jadwal tertentu.
     */
    protected function syncScheduleOfficerStToReports(Schedule $schedule, ?int $onlyUserId = null): void
    {
        $schedule->load('scheduleOfficers');

        $reportsQuery = OfficerReport::where('schedule_id', $schedule->id)->orderBy('id');
        if ($onlyUserId !== null) {
            $reportsQuery->where('user_id', $onlyUserId);
        }

        $reportsByUser = $reportsQuery->get()->groupBy('user_id');
        foreach ($reportsByUser as $userId => $userReports) {
            $slots = $schedule->scheduleOfficers
                ->where('user_id', (int) $userId)
                ->where('is_active', true)
                ->filter(fn (ScheduleOfficer $row) => (int) ($row->perjadin_quota ?? 0) > 0)
                ->sortBy(fn (ScheduleOfficer $row) => sprintf(
                    '%s_%010d',
                    $row->execution_date ? $row->execution_date->format('Y-m-d') : '9999-12-31',
                    (int) $row->id
                ))
                ->values();

            if ($slots->isEmpty()) {
                $slots = $schedule->scheduleOfficers->where('user_id', (int) $userId)->sortBy('id')->values();
            }
            if ($slots->isEmpty()) {
                continue;
            }

            foreach ($userReports->values() as $idx => $rep) {
                /** @var ScheduleOfficer $slot */
                $slot = $slots->get(min($idx, $slots->count() - 1));
                $slotStNum = trim((string) ($slot->st_number ?? ''));
                $slotStDate = $slot->st_date?->format('Y-m-d');

                if ($slotStNum === '' && $slotStDate === null) {
                    continue;
                }

                $newNum = $slotStNum !== '' ? $slotStNum : ($rep->st_number ?: '');
                $newDate = $slotStDate ?? ($rep->st_date?->format('Y-m-d') ?? $rep->activity_date?->format('Y-m-d'));
                $rep->update([
                    'st_number' => $newNum !== '' ? $newNum : null,
                    'st_date' => $newDate,
                    'basis_st' => OfficerReport::formatBasisSt($newNum, $newDate),
                ]);
            }
        }
    }

    public function exportOfficers(Schedule $schedule)
    {
        $schedule->load(['scheduleOfficers.user', 'assignment.assignmentOfficers.user']);

        $orderedOfficers = $schedule->scheduleOfficers
            ->groupBy('user_id')
            ->flatten(1)
            ->values();

        $userTotals = $orderedOfficers->countBy('user_id');
        $userRunning = [];

        $headersList = [
            'No.',
            'Nama Petugas',
            'NIP / ID',
            'Status Keanggotaan',
            'Role',
            'Wilayah Asal',
            'Tgl Pelaksanaan Lapangan',
            'Jumlah Sampel',
            'Satuan Sampel (1 bila rumah tangga; 2 = usaha; 3 = keluarga; 4 = sensus; 5 = blok sensus; 6 = SLS; 7 = Responden)',
            'Jumlah Perjadin',
            'Satuan Perjadin (kode 1 untuk OK; kode 2 untuk OP)',
            'Biaya Translok (Rp)',
            'Uang Harian (Rp)',
            'Lokasi Tujuan Perjalanan',
            'Nomor Surat Tugas',
            'Tanggal Surat Tugas',
            'Perihal Surat Tugas',
            'Link Dokumen Surat Tugas',
        ];

        $rows = [];
        foreach ($orderedOfficers as $idx => $officer) {
            $userRunning[$officer->user_id] = ($userRunning[$officer->user_id] ?? 0) + 1;
            $allocNumber = $userRunning[$officer->user_id];
            $hasDuplicates = ($userTotals[$officer->user_id] ?? 1) > 1;

            $assignmentOfficer = $officer->resolveMatchingAssignmentOfficer($schedule);
            $roleCode = strtoupper($assignmentOfficer->activity_role ?? ($officer->activity_role ?: ($officer->user->field_role ?? 'PPL')));
            $originLoc = $schedule->isDynamicOriginLocation()
                ? (trim((string) ($assignmentOfficer?->resolved_origin_location ?? '')) ?: $schedule->resolveOfficerOriginLocation((int) $officer->user_id, $officer))
                : (trim((string) ($schedule->origin_location ?: Schedule::ORIGIN_KANTOR_BPS)));
            $unitDisplay = strtoupper($officer->perjadin_unit ?? 'OK');
            $translokAmt = $officer->resolvedTransportCost($schedule);
            $dailyAmt = $officer->resolvedDailyAllowance($schedule);
            $destLoc = (string) ($officer->resolvedDestinationLocation($schedule, $assignmentOfficer) ?? '');

            $rows[] = [
                $idx + 1,
                $officer->user->name ?? '-',
                $officer->user?->nip ?: ($officer->user?->nik ?: ($officer->user?->username ?: '-')),
                $officer->isOrganik() ? 'Organik' : 'Mitra',
                $roleCode,
                $originLoc !== '' ? $originLoc : '-',
                $officer->execution_date ? $officer->execution_date->format('Y-m-d') : '-',
                (int) ($officer->sample_quota ?? 0),
                (string) Schedule::sampleUnitToExcelCode($officer->sample_unit ?? 'Rumah Tangga'),
                (int) ($officer->perjadin_quota ?? 0),
                (string) Schedule::perjadinUnitToExcelCode($unitDisplay),
                $translokAmt !== null ? (string) $translokAmt : '-',
                ($unitDisplay === Schedule::UNIT_OP && $dailyAmt !== null) ? (string) $dailyAmt : '-',
                $destLoc !== '' ? $destLoc : '-',
                $officer->st_number ?: '-',
                $officer->st_date ? $officer->st_date->format('Y-m-d') : '-',
                $officer->st_subject ?: '-',
                $officer->st_document_link ?: '-',
            ];
        }

        $colWidths = [6, 32, 22, 18, 18, 28, 22, 15, 38, 16, 32, 20, 20, 28, 24, 15, 34, 38];
        $tmpPath = tempnam(sys_get_temp_dir(), 'exp_sched_officers_') . '.xlsx';
        $this->createCleanXlsxTemplate($tmpPath, $headersList, $rows, 'Daftar Petugas', $colWidths);

        $slugTitle = \Illuminate\Support\Str::slug($schedule->title, '_') ?: ('jadwal_' . $schedule->id);
        $fileName = 'Daftar_Petugas_' . $slugTitle . '.xlsx';

        ActivityLog::log(
            'export',
            'schedules',
            "Mengunduh data Excel daftar petugas & alokasi jatah pada jadwal {$schedule->title} ({$orderedOfficers->count()} baris)."
        );

        return response()->stream(function () use ($tmpPath) {
            readfile($tmpPath);
            @unlink($tmpPath);
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }

    /**
     * Pratinjau (Preview AJAX) unggahan Excel Daftar Petugas & Alokasi Jatah Lapangan.
     */
    public function previewOfficersExcel(Request $request, Schedule $schedule)
    {
        $request->validate([
            'excel_file' => ['required', 'file', 'extensions:xlsx,xls,csv,txt', 'max:10240'],
        ], [
            'excel_file.required' => 'Pilih berkas Excel (.xlsx) atau CSV terlebih dahulu.',
            'excel_file.extensions' => 'Format berkas harus berupa .xlsx, .xls, atau .csv.',
            'excel_file.max' => 'Ukuran berkas maksimal adalah 10 MB.',
        ]);

        try {
            $parsed = $this->parseAndNormalizeOfficersExcel($request, $schedule);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membaca berkas Excel: ' . $e->getMessage(),
            ], 422);
        }

        if (empty($parsed['rows'])) {
            return response()->json([
                'success' => false,
                'message' => 'Berkas Excel kosong atau tidak ditemukan baris petugas yang valid. Pastikan kolom Nama Petugas atau NIP/ID terisi.',
            ], 422);
        }

        $warningMsg = $parsed['unmatched_count'] > 0
            ? $parsed['unmatched_count'] . ' baris tidak cocok dengan data pengguna (' . implode(', ', array_slice($parsed['unmatched_names'], 0, 5)) . '). Perbaiki nama / NIP terlebih dahulu sebelum menerapkan.'
            : $parsed['matched_count'] . ' baris data petugas siap menggantikan isi Daftar Petugas & Alokasi Jatah Lapangan pada agenda ini.';

        return response()->json([
            'success' => true,
            'count' => count($parsed['rows']),
            'matched_count' => $parsed['matched_count'],
            'unmatched_count' => $parsed['unmatched_count'],
            'unmatched_names' => $parsed['unmatched_names'],
            'rows' => $parsed['rows'],
            'message' => $warningMsg,
        ]);
    }

    /**
     * Terapkan data Excel untuk mengubah/mengganti Daftar Petugas & Alokasi Jatah Lapangan pada jadwal ini.
     */
    public function importOfficersExcel(Request $request, Schedule $schedule)
    {
        $request->validate([
            'excel_file' => ['required', 'file', 'extensions:xlsx,xls,csv,txt', 'max:10240'],
        ], [
            'excel_file.required' => 'Pilih berkas Excel (.xlsx) atau CSV yang akan diunggah.',
            'excel_file.extensions' => 'Format berkas harus berupa .xlsx, .xls, atau .csv.',
            'excel_file.max' => 'Ukuran berkas maksimal adalah 10 MB.',
        ]);

        try {
            $parsed = $this->parseAndNormalizeOfficersExcel($request, $schedule);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal memproses berkas Excel: ' . $e->getMessage());
        }

        if (empty($parsed['rows'])) {
            return back()->with('error', 'Berkas Excel kosong atau tidak ada baris data petugas yang terbaca.');
        }

        if ($parsed['unmatched_count'] > 0) {
            $namesPreview = implode(', ', array_slice($parsed['unmatched_names'], 0, 5));
            return back()->with('error', "Import dibatalkan karena {$parsed['unmatched_count']} petugas pada Excel tidak ditemukan di sistem ({$namesPreview}). Data lama tetap dipertahankan.");
        }

        $importedCount = 0;

        DB::transaction(function () use ($schedule, $parsed, &$importedCount) {
            $existingNotesByUser = [];
            foreach ($schedule->scheduleOfficers()->orderBy('id')->get() as $existing) {
                $existingNotesByUser[(int) $existing->user_id][] = $existing->notes;
            }

            $schedule->scheduleOfficers()->delete();

            foreach ($parsed['rows'] as $row) {
                $userId = (int) $row['user_id'];
                $preservedNote = !empty($existingNotesByUser[$userId])
                    ? array_shift($existingNotesByUser[$userId])
                    : null;

                ScheduleOfficer::create([
                    'schedule_id' => $schedule->id,
                    'user_id' => $userId,
                    'member_type' => $row['member_type'],
                    'activity_role' => $row['activity_role'],
                    'execution_date' => $row['execution_date'],
                    'sample_quota' => $row['sample_quota'],
                    'sample_unit' => $row['sample_unit'],
                    'perjadin_quota' => $row['perjadin_quota'],
                    'perjadin_unit' => $row['perjadin_unit'],
                    'transport_cost' => $row['transport_cost'],
                    'daily_allowance' => $row['daily_allowance'],
                    'destination_location' => $row['destination_location'],
                    'st_number' => $row['st_number'],
                    'st_date' => $row['st_date'],
                    'st_subject' => $row['st_subject'],
                    'st_document_link' => $row['st_document_link'],
                    'sk_number' => $row['sk_number'] ?? $schedule->sk_number,
                    'sk_date' => $row['sk_date'] ?? $schedule->sk_date?->format('Y-m-d'),
                    'sk_subject' => $row['sk_subject'] ?? $schedule->sk_subject,
                    'sk_document_link' => $row['sk_document_link'] ?? $schedule->sk_document_link,
                    'is_active' => true,
                    'notes' => $preservedNote,
                ]);
                $importedCount++;
            }
        });

        $this->syncScheduleOfficerStToReports($schedule);

        ActivityLog::log(
            'update',
            'schedules',
            "Memperbarui Daftar Petugas & Alokasi Jatah Lapangan pada jadwal '{$schedule->title}' dari berkas Excel ({$importedCount} baris)."
        );

        return back()->with('success', "Berhasil memperbarui {$importedCount} baris pada Daftar Petugas & Alokasi Jatah Lapangan sesuai berkas Excel!");
    }

    /**
     * Download format template Excel / CSV untuk import massal jadwal kegiatan.
     */
    public function downloadTemplate(Request $request)
    {
        $headersList = [
            'NO',
            'Nama Agenda',
            'Kegiatan Terkait',
            'Petugas Terkait',
            'Waktu Mulai',
            'Waktu Selesai',
            'Lokasi / Tempat',
            'Status',
            'Catatan / Perlengkapan',
        ];

        $sampleRows = [
            [
                1,
                'Briefing Tim & Pembagian Peta Kerja Lapangan',
                'Survey Pola Konsumsi Rumah Tangga (SPKI)',
                'Dini Amirul, S.ST, MIDS, M.Ec.Dev.',
                '2026-11-21 08:30',
                '2026-11-21 11:30',
                'Ruang Rapat Kantor BPS Kolaka Utara',
                'Terjadwal',
                'Membawa laptop, map dokumen, dan surat tugas.',
            ],
            [
                2,
                'Pencacahan Lapangan Responden Blok Sensus 001B',
                'Survey Pola Konsumsi Rumah Tangga (SPKI)',
                'Evayana',
                '2026-11-22 09:00',
                '2026-11-22 15:00',
                'Kecamatan Lasusua',
                'Terjadwal',
                'Pencacahan sampel responden 1 s.d 10.',
            ],
            [
                3,
                'Evaluasi Progres Mingguan & Validasi BAST',
                'Survey Pola Konsumsi Rumah Tangga (SPKI)',
                '-- Seluruh Petugas (Umum) --',
                '2026-11-25 14:00',
                '2026-11-25 16:30',
                'Aula Lantai 2 BPS Kolaka Utara',
                'Terjadwal',
                'Membawa seluruh berkas rekapitulasi lapangan.',
            ],
        ];

        if ($request->query('format') === 'xlsx') {
            $tmpPath = tempnam(sys_get_temp_dir(), 'tpl_schedule_') . '.xlsx';
            $this->createCleanXlsxTemplate($tmpPath, $headersList, $sampleRows);

            return response()->stream(function () use ($tmpPath) {
                readfile($tmpPath);
                @unlink($tmpPath);
            }, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename=Template_Jadwal_Kegiatan_SIMPEL.xlsx',
            ]);
        }

        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename=Template_Jadwal_Kegiatan_SIMPEL.csv',
        ];

        $callback = function () use ($headersList, $sampleRows) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headersList);
            foreach ($sampleRows as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Preview dan ekstrak data jadwal kegiatan dari Excel / CSV secara instan via AJAX.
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
            $parsedRows = $this->excelParser->parseGeneric($file->getRealPath(), $ext);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membaca berkas Excel: ' . $e->getMessage(),
            ], 422);
        }

        if (empty($parsedRows)) {
            return response()->json([
                'success' => false,
                'message' => 'Berkas Excel kosong atau tidak ada baris data yang terbaca.',
            ], 422);
        }

        $normalized = $this->normalizeScheduleRows($parsedRows);

        if (empty($normalized)) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ditemukan baris agenda kegiatan yang valid pada berkas Excel. Pastikan kolom Nama Agenda terisi.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'count' => count($normalized),
            'schedules' => $normalized,
            'message' => count($normalized) . ' agenda kegiatan berhasil dibaca dan siap di-generate!',
        ]);
    }

    /**
     * Import dan generate jadwal kegiatan secara massal ke database dari file Excel / CSV.
     */
    public function importExcel(Request $request)
    {
        $request->validate([
            'excel_file' => ['required', 'file', 'extensions:xlsx,xls,csv,txt', 'max:10240'],
            'import_mode' => ['nullable', 'in:append,replace'],
        ], [
            'excel_file.required' => 'Pilih berkas Excel (.xlsx) atau CSV yang akan diunggah.',
            'excel_file.extensions' => 'Format berkas harus berupa .xlsx, .xls, atau .csv.',
            'excel_file.max' => 'Ukuran berkas maksimal adalah 10 MB.',
        ]);

        $file = $request->file('excel_file');
        $ext = $file->getClientOriginalExtension();
        $importMode = $request->input('import_mode', 'append');

        try {
            $parsedRows = $this->excelParser->parseGeneric($file->getRealPath(), $ext);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal memproses berkas Excel: ' . $e->getMessage());
        }

        if (empty($parsedRows)) {
            return back()->with('error', 'Berkas Excel kosong atau tidak ada baris data yang terbaca.');
        }

        $normalized = $this->normalizeScheduleRows($parsedRows);

        if (empty($normalized)) {
            return back()->with('error', 'Tidak ditemukan baris jadwal yang valid. Pastikan kolom Nama Agenda terisi.');
        }

        $createdCount = 0;

        DB::transaction(function () use ($normalized, $importMode, &$createdCount) {
            if ($importMode === 'replace') {
                ScheduleOfficer::query()->delete();
                Schedule::withTrashed()->forceDelete();
            }

            foreach ($normalized as $item) {
                $schedule = Schedule::create([
                    'title' => $item['title'],
                    'assignment_id' => $item['assignment_id'],
                    'officer_id' => $item['officer_id'],
                    'start_time' => $item['start_time'],
                    'end_time' => $item['end_time'],
                    'location' => $item['location'],
                    'notes' => $item['notes'],
                    'status' => $item['status'],
                    'officer_status' => $item['officer_status'] ?? 'active',
                    'sample_quota' => $item['sample_quota'] ?? 0,
                    'sample_unit' => $item['sample_unit'] ?? 'Rumah Tangga',
                    'perjadin_quota' => $item['perjadin_quota'] ?? 1,
                    'perjadin_unit' => $item['perjadin_unit'] ?? 'OK',
                ]);

                if ($this->sheetService->isConfigured()) {
                    $this->sheetService->insert('schedules', [
                        'id' => $schedule->id,
                        'title' => $schedule->title,
                        'assignment_id' => $schedule->assignment_id ?? '',
                        'officer_id' => $schedule->officer_id ?? '',
                        'start_time' => $schedule->start_time->toISOString(),
                        'end_time' => $schedule->end_time->toISOString(),
                        'location' => $schedule->location,
                        'notes' => $schedule->notes ?? '',
                        'status' => $schedule->status,
                        'officer_status' => $schedule->officer_status ?? 'active',
                        'created_at' => now()->toISOString(),
                        'updated_at' => now()->toISOString(),
                    ]);
                }

                $createdCount++;
            }

            ActivityLog::log(
                'import',
                'schedules',
                "Mengimpor & meng-generate {$createdCount} jadwal kegiatan sekaligus dari berkas Excel (Mode: {$importMode})."
            );
        });

        $actionText = ($importMode === 'replace') ? 'menggantikan jadwal lama dan meng-generate' : 'meng-generate';

        return redirect()->route('admin.schedules.index')
            ->with('success', "Berhasil {$actionText} {$createdCount} agenda kegiatan dari berkas Excel!");
    }

    /**
     * Normalisasi baris mentah dari file Excel menjadi struktur jadwal kegiatan yang valid.
     */
    protected function normalizeScheduleRows(array $rawRows): array
    {
        $assignments = Assignment::all();
        $officers = User::all();
        $normalized = [];

        foreach ($rawRows as $idx => $row) {
            $title = $this->findColValue($row, ['namaagenda', 'judulagenda', 'agenda', 'kegiatanagenda', 'namakegiatan', 'judul']);
            if (empty($title)) {
                continue;
            }

            // Matching Kegiatan
            $assignmentId = null;
            $assignmentTitle = '-';
            $activityVal = $this->findColValue($row, ['kegiatanterkait', 'kegiatan', 'survei', 'assignment', 'namasurvei', 'proyek']);
            if (!empty($activityVal)) {
                $activityClean = trim($activityVal);
                if (is_numeric($activityClean)) {
                    $foundAssign = $assignments->firstWhere('id', (int) $activityClean);
                } else {
                    $foundAssign = $assignments->first(fn ($a) => stripos($a->title, $activityClean) !== false || stripos($activityClean, $a->title) !== false);
                }
                if ($foundAssign) {
                    $assignmentId = $foundAssign->id;
                    $assignmentTitle = $foundAssign->title;
                } else {
                    $assignmentTitle = $activityClean;
                }
            }

            // Matching Petugas
            $officerId = null;
            $officerName = '-- Seluruh Petugas (Umum) --';
            $officerVal = $this->findColValue($row, ['petugasterkait', 'petugas', 'namapetugas', 'pegawai', 'nip', 'username', 'pelaksana']);
            if (!empty($officerVal)) {
                $officerClean = trim($officerVal);
                $isAll = preg_match('/seluruh|semua|umum|\-\-/i', $officerClean);
                if (!$isAll) {
                    if (is_numeric($officerClean) && strlen($officerClean) <= 6) {
                        $foundOff = $officers->firstWhere('id', (int) $officerClean);
                    } else {
                        $foundOff = $officers->first(function ($u) use ($officerClean) {
                            return (!empty($u->nik) && $u->nik === $officerClean)
                                || (!empty($u->username) && strcasecmp($u->username, $officerClean) === 0)
                                || stripos($u->name, $officerClean) !== false
                                || stripos($officerClean, $u->name) !== false;
                        });
                    }

                    if ($foundOff) {
                        $officerId = $foundOff->id;
                        $officerName = $foundOff->name;
                    } else {
                        $officerName = $officerClean;
                    }
                }
            }

            // Waktu Mulai & Selesai
            $startVal = $this->findColValue($row, ['waktumulai', 'mulai', 'tanggalmulai', 'waktu', 'tanggal', 'starttime', 'start']);
            $startTime = $this->parseExcelDateTime($startVal);
            if (!$startTime) {
                $startTime = now()->addDays($idx + 1)->setTime(8, 30);
            }

            $endVal = $this->findColValue($row, ['waktuselesai', 'selesai', 'tanggalselesai', 'endtime', 'end']);
            $endTime = $this->parseExcelDateTime($endVal);
            if (!$endTime || $endTime->lessThanOrEqualTo($startTime)) {
                $endTime = $startTime->copy()->addHours(2);
            }

            // Lokasi
            $location = $this->findColValue($row, ['lokasi', 'tempat', 'ruang', 'ruangpertemuan', 'location']);
            if (empty($location)) {
                $location = 'Kantor BPS Kabupaten Kolaka Utara';
            }

            // Status
            $statusVal = strtolower(trim((string) $this->findColValue($row, ['status', 'statusjadwal', 'state'], 'scheduled')));
            $status = match (true) {
                str_contains($statusVal, 'selesai') || str_contains($statusVal, 'completed') || str_contains($statusVal, 'done') => 'completed',
                str_contains($statusVal, 'berlangsung') || str_contains($statusVal, 'progress') || str_contains($statusVal, 'jalan') => 'in_progress',
                str_contains($statusVal, 'batal') || str_contains($statusVal, 'cancel') => 'cancelled',
                default => 'scheduled',
            };

            $statusLabel = match ($status) {
                'completed' => 'Selesai',
                'in_progress' => 'Sedang Berlangsung',
                'cancelled' => 'Dibatalkan',
                default => 'Terjadwal',
            };

            // Status Petugas (Aktif / Tidak Aktif)
            $officerStatusVal = strtolower(trim((string) $this->findColValue($row, ['statuspetugas', 'keaktifanpetugas', 'keaktifan', 'officerstatus', 'status_petugas'], 'active')));
            $officerStatus = (str_contains($officerStatusVal, 'tidak') || str_contains($officerStatusVal, 'non') || str_contains($officerStatusVal, 'inact')) ? 'inactive' : 'active';
            $officerStatusLabel = $officerStatus === 'active' ? 'Aktif' : 'Tidak Aktif';

            // Catatan
            $notes = $this->findColValue($row, ['catatan', 'perlengkapan', 'instruksi', 'keterangan', 'notes']);

            // Jatah Sampel & Perjadin
            $sampleQuotaVal = $this->findColValue($row, ['jumlahsampel', 'jmlsampel', 'sampel', 'targetsample', 'kuotasampel', 'target']);
            $sampleQuota = is_numeric($sampleQuotaVal) ? max(0, (int) $sampleQuotaVal) : 0;

            $sampleUnitVal = $this->findColValue($row, ['satuansampel', 'satuan', 'jenissampel', 'unit']);
            $sampleUnit = !empty($sampleUnitVal) ? trim($sampleUnitVal) : 'Rumah Tangga';

            $perjadinQuotaVal = $this->findColValue($row, ['jumlahperjadin', 'jmlperjadin', 'perjadin', 'kuotaperjadin']);
            $perjadinQuota = is_numeric($perjadinQuotaVal) ? min(1, max(0, (int) $perjadinQuotaVal)) : 1;

            $perjadinUnitVal = strtoupper(trim((string) $this->findColValue($row, ['satuanperjadin', 'tipeperjadin', 'jenisperjadin'], 'OK')));
            $perjadinUnit = str_contains($perjadinUnitVal, 'OP') ? 'OP' : 'OK';

            $normalized[] = [
                'no' => count($normalized) + 1,
                'title' => $title,
                'assignment_id' => $assignmentId,
                'assignment_title' => $assignmentTitle,
                'officer_id' => $officerId,
                'officer_name' => $officerName,
                'start_time' => $startTime->format('Y-m-d H:i:s'),
                'start_time_formatted' => $startTime->translatedFormat('d M Y, H:i'),
                'end_time' => $endTime->format('Y-m-d H:i:s'),
                'end_time_formatted' => $endTime->translatedFormat('d M Y, H:i'),
                'time_range_formatted' => $startTime->format('d/m/Y H:i') . ' - ' . $endTime->format('H:i'),
                'location' => $location,
                'status' => $status,
                'status_label' => $statusLabel,
                'officer_status' => $officerStatus,
                'officer_status_label' => $officerStatusLabel,
                'sample_quota' => $sampleQuota,
                'sample_unit' => $sampleUnit,
                'perjadin_quota' => $perjadinQuota,
                'perjadin_unit' => $perjadinUnit,
                'notes' => $notes ?: '',
            ];
        }

        return $normalized;
    }

    protected function parseAndNormalizeOfficersExcel(Request $request, Schedule $schedule): array
    {
        $file = $request->file('excel_file');
        $ext = $file->getClientOriginalExtension();
        $parsedRows = $this->excelParser->parseGeneric($file->getRealPath(), $ext);

        if (empty($parsedRows)) {
            return [
                'rows' => [],
                'matched_count' => 0,
                'unmatched_count' => 0,
                'unmatched_names' => [],
            ];
        }

        return $this->normalizeScheduleOfficerRows($parsedRows, $schedule);
    }

    protected function normalizeScheduleOfficerRows(array $rawRows, Schedule $schedule): array
    {
        $schedule->loadMissing('assignment.assignmentOfficers.user');
        $users = User::orderBy('name')->get();
        $assignmentOfficers = $schedule->assignment
            ? $schedule->assignment->assignmentOfficers
            : collect();
        $assignmentUserIds = $assignmentOfficers->pluck('user_id')->map(fn ($id) => (int) $id)->all();

        $cleanDash = static function (?string $val): ?string {
            if ($val === null) {
                return null;
            }
            $trimmed = trim($val);
            return ($trimmed === '' || $trimmed === '-') ? null : $trimmed;
        };

        $normalized = [];
        $matchedCount = 0;
        $unmatchedNames = [];

        foreach ($rawRows as $row) {
            $name = $cleanDash($this->findColValue($row, ['namapetugas', 'namalengkap', 'petugas', 'officername', 'nama']));
            $nipIdRaw = $cleanDash($this->findColValue($row, ['nipid', 'nip', 'nik', 'idsobat', 'username']));
            $nipId = $nipIdRaw !== null ? preg_replace('/\.0+$/', '', $nipIdRaw) : null;

            if ($name === null && $nipId === null) {
                continue;
            }

            $matchedUser = $this->matchOfficerFromExcelRow($users, $nipId, $name, $assignmentUserIds);
            $displayLabel = $name ?? $nipId ?? '-';

            if ($matchedUser) {
                $matchedCount++;
            } else {
                $unmatchedNames[] = $displayLabel;
            }

            $statusKeanggotaan = strtolower((string) ($cleanDash($this->findColValue($row, ['statuskeanggotaan', 'keanggotaan', 'membertype'])) ?? ''));
            if (str_contains($statusKeanggotaan, 'organik') || str_contains($statusKeanggotaan, 'pegawai')) {
                $memberType = 'organik';
            } elseif (str_contains($statusKeanggotaan, 'mitra')) {
                $memberType = 'mitra';
            } elseif ($matchedUser) {
                $memberType = in_array($matchedUser->role, ['pegawai', 'admin', 'pimpinan'], true) ? 'organik' : 'mitra';
            } else {
                $memberType = 'mitra';
            }

            $asgnOfficer = $matchedUser
                ? (new ScheduleOfficer(['user_id' => $matchedUser->id]))
                    ->setRelation('user', $matchedUser)
                    ->resolveMatchingAssignmentOfficer($schedule)
                : null;
            $roleVal = $cleanDash($this->findColValue($row, ['role', 'peran', 'activityrole']));
            $activityRole = $roleVal !== null
                ? strtoupper($roleVal)
                : ($asgnOfficer?->activity_role ?: ($memberType === 'organik' ? 'PML' : 'PPL'));

            $sampleVal = $this->findColValue($row, ['jumlahsampel', 'jmlsampel', 'sampel', 'kuotasampel']);
            $sampleQuota = is_numeric($sampleVal) ? max(0, (int) $sampleVal) : 0;
            $sampleUnit = Schedule::parseSampleUnitFromExcel(
                $cleanDash($this->findColValue($row, ['satuansampel', 'unitsampel'])),
                $schedule->sample_unit ?: 'Rumah Tangga'
            );

            $perjadinVal = $this->findColValue($row, ['jumlahperjadin', 'jmlperjadin', 'perjadin', 'kuotaperjadin']);
            $rawPerjadin = is_numeric($perjadinVal) ? (int) $perjadinVal : 1;
            $perjadinClamped = ($rawPerjadin > 1);
            $perjadinQuota = min(1, max(0, $rawPerjadin));

            $perjadinUnit = Schedule::parsePerjadinUnitFromExcel(
                $cleanDash($this->findColValue($row, ['satuanperjadin', 'tipeperjadin', 'jenisperjadin'])),
                $schedule->perjadin_unit ?: Schedule::UNIT_OK
            );

            $translokRaw = $cleanDash($this->findColValue($row, ['biayatranslokrp', 'biayatranslok', 'translok', 'transportcost']));
            $dailyRaw = $cleanDash($this->findColValue($row, ['uangharianrp', 'uangharian', 'dailyallowance']));
            $costs = Schedule::normalizePerjadinCosts($perjadinUnit, $translokRaw, $dailyRaw);

            $execDate = $this->parseExcelDateOnly($cleanDash($this->findColValue($row, ['tglpelaksanaanlapangan', 'tanggalpelaksanaanlapangan', 'tgllapangan', 'tanggallapangan', 'executiondate'])));
            $destLoc = $cleanDash($this->findColValue($row, ['lokasitujuanperjalanan', 'lokasitujuan', 'tujuanperjalanan', 'destinationlocation', 'wilayahtugas']));
            $stNumber = $cleanDash($this->findColValue($row, ['nomorsurattugas', 'nosurattugas', 'stnumber', 'nomorst', 'nost']));
            $stDate = $this->parseExcelDateOnly($cleanDash($this->findColValue($row, ['tanggalsurattugas', 'tglsurattugas', 'stdate', 'tanggalst', 'tglst'])));
            $stSubject = $cleanDash($this->findColValue($row, ['perihalsurattugas', 'prihalsurattugas', 'stsubject', 'perihalst', 'prihalst', 'perihal']));
            $stLink = $cleanDash($this->findColValue($row, ['linkdokumensurattugas', 'linksurattugas', 'stdocumentlink', 'linkst']));
            $skNumber = $cleanDash($this->findColValue($row, ['nomorsk', 'nosk', 'sknumber', 'nomorsuratkeputusan', 'nosuratkeputusan']));
            $skDate = $this->parseExcelDateOnly($cleanDash($this->findColValue($row, ['tanggalsk', 'tglsk', 'skdate', 'tanggalsuratkeputusan', 'tglsuratkeputusan'])));
            $skSubject = $cleanDash($this->findColValue($row, ['perihalsk', 'prihalsk', 'sksubject', 'perihalsuratkeputusan', 'prihalsuratkeputusan']));
            $skLink = $cleanDash($this->findColValue($row, ['linkdokumensk', 'linksk', 'dokumensk', 'skdocumentlink', 'linksuratkeputusan']));

            $normalized[] = [
                'no' => count($normalized) + 1,
                'is_matched' => (bool) $matchedUser,
                'user_id' => $matchedUser?->id,
                'officer_name' => $matchedUser?->name ?? $displayLabel,
                'nip_id' => $matchedUser?->nik ?: ($matchedUser?->username ?: ($nipId ?? '-')),
                'member_type' => $memberType,
                'member_type_label' => $memberType === 'organik' ? 'Organik' : 'Mitra',
                'activity_role' => $activityRole,
                'execution_date' => $execDate,
                'sample_quota' => $sampleQuota,
                'sample_unit' => $sampleUnit,
                'perjadin_quota' => $perjadinQuota,
                'perjadin_clamped' => $perjadinClamped,
                'perjadin_unit' => $perjadinUnit,
                'transport_cost' => $costs['transport_cost'],
                'daily_allowance' => $costs['daily_allowance'],
                'destination_location' => $destLoc,
                'st_number' => $stNumber,
                'st_date' => $stDate,
                'st_subject' => $stSubject,
                'st_document_link' => $stLink,
                'sk_number' => $skNumber,
                'sk_date' => $skDate,
                'sk_subject' => $skSubject,
                'sk_document_link' => $skLink,
            ];
        }

        return [
            'rows' => $normalized,
            'matched_count' => $matchedCount,
            'unmatched_count' => count($unmatchedNames),
            'unmatched_names' => $unmatchedNames,
        ];
    }

    protected function matchOfficerFromExcelRow($users, ?string $nipId, ?string $name, array $priorityUserIds = []): ?User
    {
        $normalizeCode = static fn (?string $val): string => preg_replace('/\s+/', '', mb_strtolower(trim((string) $val))) ?? '';

        if ($nipId !== null) {
            $idNormalized = $normalizeCode($nipId);
            $byId = $users->first(function (User $u) use ($idNormalized, $normalizeCode) {
                $uNik = $normalizeCode($u->nik ?? ($u->getAttribute('nip') ?? null));
                $uSobat = $normalizeCode($u->sobat_id ?? null);
                $uUser = mb_strtolower(trim((string) ($u->username ?? '')));
                return ($uNik !== '' && $uNik === $idNormalized)
                    || ($uSobat !== '' && $uSobat === $idNormalized)
                    || ($uUser !== '' && $uUser === $idNormalized);
            });
            if ($byId) {
                return $byId;
            }
        }

        if ($name !== null) {
            $normalizeName = static fn (string $s): string => mb_strtolower(trim(preg_replace('/\s+/', ' ', $s) ?? $s));
            $targetName = $normalizeName($name);
            $nameMatches = $users->filter(fn (User $u) => $normalizeName((string) $u->name) === $targetName);

            // Jika NIP/ID diisi namun tidak cocok, jangan menebak petugas lain yang sudah memiliki NIK/NIP berbeda
            if ($nipId !== null) {
                $nameMatches = $nameMatches->filter(function (User $u) use ($normalizeCode) {
                    return $normalizeCode($u->nik ?? ($u->getAttribute('nip') ?? null)) === '';
                });
            }

            if ($nameMatches->isNotEmpty()) {
                if (!empty($priorityUserIds)) {
                    $preferred = $nameMatches->first(fn (User $u) => in_array((int) $u->id, $priorityUserIds, true));
                    if ($preferred) {
                        return $preferred;
                    }
                }
                return $nameMatches->first();
            }
        }

        return null;
    }

    protected function parseExcelDateOnly(?string $val): ?string
    {
        if ($val === null || trim($val) === '' || trim($val) === '-') {
            return null;
        }

        $parsed = $this->parseExcelDateTime($val);
        return $parsed?->toDateString();
    }

    /**
     * Mencari nilai kolom dalam row Excel berdasarkan kata kunci yang fleksibel.
     */
    protected function findColValue(array $row, array $possibleKeywords, $default = null)
    {
        // 1. Prioritaskan pencarian kecocokan persis (exact match)
        foreach ($possibleKeywords as $keyword) {
            $cleanKeyword = strtolower(trim(preg_replace('/[^a-zA-Z0-9]/', '', $keyword)));
            foreach ($row as $k => $v) {
                $normalizedKey = strtolower(trim(preg_replace('/[^a-zA-Z0-9]/', '', (string) $k)));
                if ($normalizedKey === $cleanKeyword) {
                    $val = trim((string) $v);
                    if ($val !== '') {
                        return $val;
                    }
                }
            }
        }

        // 2. Pencarian substring
        foreach ($possibleKeywords as $keyword) {
            $cleanKeyword = strtolower(trim(preg_replace('/[^a-zA-Z0-9]/', '', $keyword)));
            foreach ($row as $k => $v) {
                $normalizedKey = strtolower(trim(preg_replace('/[^a-zA-Z0-9]/', '', (string) $k)));
                if (str_contains($normalizedKey, $cleanKeyword)) {
                    $val = trim((string) $v);
                    if ($val !== '') {
                        return $val;
                    }
                }
            }
        }

        return $default;
    }

    /**
     * Parsing tanggal dan waktu Excel dari berbagai format (string atau serial number).
     */
    protected function parseExcelDateTime(?string $val): ?Carbon
    {
        if (empty($val)) {
            return null;
        }

        $val = trim($val);

        // Jika berupa nomor serial date bawaan Excel (misal: 45617.35416)
        if (is_numeric($val) && (float) $val > 1000) {
            $days = (int) $val;
            $fraction = (float) $val - $days;
            $seconds = (int) round($fraction * 86400);
            $unixTimestamp = ($days - 25569) * 86400 + $seconds;

            return Carbon::createFromTimestamp($unixTimestamp);
        }

        try {
            // Format Indonesia: DD/MM/YYYY HH:mm atau DD-MM-YYYY HH:mm
            if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})(?:\s+(\d{1,2}):(\d{1,2}))?$/', $val, $m)) {
                $day = str_pad($m[1], 2, '0', STR_PAD_LEFT);
                $month = str_pad($m[2], 2, '0', STR_PAD_LEFT);
                $year = $m[3];
                $hour = isset($m[4]) ? str_pad($m[4], 2, '0', STR_PAD_LEFT) : '08';
                $minute = isset($m[5]) ? str_pad($m[5], 2, '0', STR_PAD_LEFT) : '30';

                return Carbon::createFromFormat('Y-m-d H:i:s', "{$year}-{$month}-{$day} {$hour}:{$minute}:00");
            }

            return Carbon::parse($val);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Generate file Excel (.xlsx) murni menggunakan ZipArchive tanpa dependensi eksternal.
     */
    protected function createCleanXlsxTemplate(
        string $outputPath,
        array $headers,
        array $rows,
        string $sheetName = 'Jadwal Kegiatan',
        array $colWidths = []
    ): void {
        $zip = new ZipArchive();
        if ($zip->open($outputPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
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

        $safeSheetName = htmlspecialchars(mb_substr($sheetName, 0, 31), ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="' . $safeSheetName . '" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>');

        $sanitizeCell = static function ($value): string {
            $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', (string) $value);
            return $cleaned !== null ? $cleaned : (string) $value;
        };

        $sharedStrings = [];
        foreach ($headers as $h) {
            $sharedStrings[] = $sanitizeCell($h);
        }
        foreach ($rows as $r) {
            foreach ($r as $cell) {
                $sharedStrings[] = $sanitizeCell($cell);
            }
        }

        $ssXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="'.count($sharedStrings).'" uniqueCount="'.count($sharedStrings).'">';
        foreach ($sharedStrings as $str) {
            $ssXml .= '<si><t>' . htmlspecialchars($str, ENT_XML1 | ENT_COMPAT, 'UTF-8') . '</t></si>';
        }
        $ssXml .= '</sst>';
        $zip->addFromString('xl/sharedStrings.xml', $ssXml);

        $effectiveWidths = !empty($colWidths) ? $colWidths : [8, 38, 35, 28, 20, 20, 30, 16, 38];
        $colsXml = '';
        foreach ($effectiveWidths as $i => $w) {
            $colIdx = $i + 1;
            $colsXml .= '<col min="' . $colIdx . '" max="' . $colIdx . '" width="' . (int) $w . '" customWidth="1"/>';
        }

        $colLetterFn = static function (int $index): string {
            $letter = '';
            $n = $index;
            while ($n >= 0) {
                $letter = chr(65 + ($n % 26)) . $letter;
                $n = intdiv($n, 26) - 1;
            }
            return $letter;
        };

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <cols>' . $colsXml . '</cols>
  <sheetData>';

        $strIndex = 0;
        // Row 1 (Header)
        $sheetXml .= '<row r="1">';
        for ($col = 0; $col < count($headers); $col++) {
            $colLetter = $colLetterFn($col);
            $sheetXml .= '<c r="'.$colLetter.'1" t="s"><v>'.$strIndex.'</v></c>';
            $strIndex++;
        }
        $sheetXml .= '</row>';

        // Data Rows
        foreach ($rows as $rowIdx => $rowCells) {
            $rowNum = $rowIdx + 2;
            $sheetXml .= '<row r="'.$rowNum.'">';
            for ($col = 0; $col < count($rowCells); $col++) {
                $colLetter = $colLetterFn($col);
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
}

