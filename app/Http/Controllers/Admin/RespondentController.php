<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Assignment;
use App\Models\Respondent;
use App\Models\Schedule;
use App\Models\User;
use App\Services\GoogleSheetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RespondentController extends Controller
{
    protected GoogleSheetService $sheetService;

    public function __construct(GoogleSheetService $sheetService)
    {
        $this->sheetService = $sheetService;
    }

    public function index(Request $request)
    {
        $query = Respondent::with(['assignment.assignmentOfficers.user', 'officer', 'basts']);

        // 1. Search
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('family_head_name', 'like', "%{$search}%")
                  ->orWhere('informant_name', 'like', "%{$search}%")
                  ->orWhere('respondent_status', 'like', "%{$search}%")
                  ->orWhere('agency', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%")
                  ->orWhere('purpose', 'like', "%{$search}%")
                  ->orWhereHas('officer', fn($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        // 2. Filter by Assignment
        if ($assignmentId = $request->input('assignment_id')) {
            $query->where('assignment_id', $assignmentId);
        }

        // 2b. Filter by Agenda (Schedule)
        if ($scheduleId = $request->input('schedule_id')) {
            $selectedSchedule = Schedule::with('scheduleOfficers')->find($scheduleId);
            if ($selectedSchedule) {
                $schedOfficerIds = $selectedSchedule->scheduleOfficers->pluck('user_id')->toArray();
                if ($selectedSchedule->officer_id) {
                    $schedOfficerIds[] = $selectedSchedule->officer_id;
                }
                $schedOfficerIds = array_values(array_unique(array_filter($schedOfficerIds)));

                if ($selectedSchedule->assignment_id) {
                    $query->where('assignment_id', $selectedSchedule->assignment_id);
                }

                if (!empty($schedOfficerIds)) {
                    $query->whereIn('officer_id', $schedOfficerIds);
                } elseif (!$selectedSchedule->assignment_id) {
                    $query->whereRaw('1 = 0');
                }
            }
        }

        // 3. Filter by Officer
        if ($officerId = $request->input('officer_id')) {
            $query->where('officer_id', $officerId);
        }

        // 4. Filter by District / Wilayah
        if ($district = $request->input('district')) {
            $query->where('district', $district);
        }

        // 5. Filter by Sample Status (Aktif vs Nonaktif / Ganti Sampel)
        if ($sampleStatus = $request->input('sample_status')) {
            if ($sampleStatus === 'active') {
                $query->where('is_active', true);
            } elseif ($sampleStatus === 'inactive') {
                $query->where('is_active', false);
            }
        }

        // Backward compatibility for BAST status if requested
        if ($request->filled('bast_status')) {
            if ($request->input('bast_status') === 'with_bast') {
                $query->has('basts');
            } elseif ($request->input('bast_status') === 'without_bast') {
                $query->doesntHave('basts');
            }
        }

        // 6. Filter by Progress Status (Belum Didata, Sedang Didata, Selesai Didata)
        if ($progressStatus = $request->input('progress_status')) {
            $query->where('progress_status', $progressStatus);
        }

        // 7. Filter by Date
        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('input_date', '>=', $dateFrom);
        }
        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('input_date', '<=', $dateTo);
        }

        // 8. Statistics
        $totalRespondents = Respondent::count();
        $activeRespondentsCount = Respondent::where('is_active', true)->count();
        $inactiveRespondentsCount = Respondent::where('is_active', false)->count();
        $thisMonthCount = Respondent::whereMonth('input_date', now()->month)
                                    ->whereYear('input_date', now()->year)
                                    ->count();
        $uniqueAgencies = Respondent::distinct('agency')->count('agency');
        $withBastCount = Respondent::has('basts')->count();

        $respondents = $query->latest('input_date')->paginate(10)->withQueryString();

        $assignments = Assignment::orderBy('title')->get();
        $agendas = Schedule::orderBy('start_time', 'desc')->get();
        $officers = User::fieldStaff()->where('status', 'active')->orderBy('name')->get();
        $districts = Respondent::DISTRICTS;
        $assignmentOfficersMap = Assignment::getInvolvedOfficersMap();

        return view('admin.respondents.index', compact(
            'respondents',
            'search',
            'totalRespondents',
            'activeRespondentsCount',
            'inactiveRespondentsCount',
            'thisMonthCount',
            'uniqueAgencies',
            'withBastCount',
            'assignments',
            'agendas',
            'officers',
            'districts',
            'assignmentOfficersMap'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'family_head_name' => ['nullable', 'string', 'max:255'],
            'informant_name' => ['nullable', 'string', 'max:255'],
            'respondent_status' => ['nullable', 'string', 'max:100'],
            'address' => ['required', 'string'],
            'district' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:25'],
            'agency' => ['nullable', 'string', 'max:255'],
            'purpose' => ['nullable', 'string', 'max:500'],
            'assignment_id' => ['nullable', 'exists:assignments,id'],
            'officer_id' => ['required', 'exists:users,id'],
            'input_date' => ['required', 'date'],
            'is_active' => ['nullable', 'boolean'],
            'inactive_reason' => ['nullable', 'string', 'max:100'],
            'inactive_notes' => ['nullable', 'string', 'max:1000'],
            'replacement_for_id' => ['nullable', 'exists:respondents,id'],
        ], [
            'address.required' => 'Alamat responden wajib diisi.',
            'officer_id.required' => 'Petugas Lapangan / PPL wajib dipilih.',
            'input_date.required' => 'Tanggal input data wajib diisi.',
        ]);

        $headName = trim($request->input('family_head_name') ?: $request->input('name', ''));
        if (empty($headName)) {
            return back()->withErrors(['name' => 'Nama Kepala Keluarga (KRT) wajib diisi.'])->withInput();
        }

        $validated['name'] = $headName;
        $validated['family_head_name'] = $headName;
        $validated['informant_name'] = trim($request->input('informant_name') ?: $headName);
        $validated['respondent_status'] = trim($request->input('respondent_status') ?: 'Kepala Keluarga (KRT)');
        $validated['agency'] = trim($request->input('agency') ?: 'Rumah Tangga');
        $validated['is_active'] = $request->has('is_active') ? (bool) $request->input('is_active') : true;

        if (empty($validated['purpose'])) {
            if (!empty($validated['assignment_id'])) {
                $assignment = Assignment::find($validated['assignment_id']);
                $validated['purpose'] = $assignment ? $assignment->title : 'Pendataan Lapangan';
            } else {
                $validated['purpose'] = 'Pendataan Lapangan';
            }
        }

        $respondent = Respondent::create($validated);

        if ($this->sheetService->isConfigured()) {
            $this->sheetService->insert('respondents', [
                'id' => $respondent->id,
                'name' => $respondent->name,
                'family_head_name' => $respondent->family_head_name ?? $respondent->name,
                'informant_name' => $respondent->informant_name ?? $respondent->name,
                'respondent_status' => $respondent->respondent_status ?? '',
                'address' => $respondent->address,
                'phone' => $respondent->phone ?? '',
                'agency' => $respondent->agency,
                'purpose' => $respondent->purpose,
                'assignment_id' => $respondent->assignment_id ?? '',
                'officer_id' => $respondent->officer_id,
                'input_date' => $respondent->input_date->toDateString(),
                'created_at' => now()->toISOString(),
                'updated_at' => now()->toISOString(),
            ]);
        }

        ActivityLog::log(
            'create',
            'respondents',
            "Menambahkan data responden baru: {$respondent->name} ({$respondent->agency}) - KRT: {$respondent->family_head_name}."
        );

        return redirect()->route('admin.respondents.index')->with('success', "Data responden '{$respondent->name}' berhasil ditambahkan!");
    }

    public function show(Respondent $respondent)
    {
        $respondent->load(['assignment', 'officer', 'basts']);

        return response()->json([
            'success' => true,
            'data' => $respondent,
        ]);
    }

    public function update(Request $request, Respondent $respondent)
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'family_head_name' => ['nullable', 'string', 'max:255'],
            'informant_name' => ['nullable', 'string', 'max:255'],
            'respondent_status' => ['nullable', 'string', 'max:100'],
            'address' => ['required', 'string'],
            'district' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:25'],
            'agency' => ['nullable', 'string', 'max:255'],
            'purpose' => ['nullable', 'string', 'max:500'],
            'assignment_id' => ['nullable', 'exists:assignments,id'],
            'officer_id' => ['required', 'exists:users,id'],
            'input_date' => ['required', 'date'],
            'is_active' => ['nullable', 'boolean'],
            'inactive_reason' => ['nullable', 'string', 'max:100'],
            'inactive_notes' => ['nullable', 'string', 'max:1000'],
            'replacement_for_id' => ['nullable', 'exists:respondents,id'],
        ], [
            'address.required' => 'Alamat responden wajib diisi.',
            'officer_id.required' => 'Petugas Lapangan / PPL wajib dipilih.',
            'input_date.required' => 'Tanggal input data wajib diisi.',
        ]);

        $headName = trim($request->input('family_head_name') ?: $request->input('name', ''));
        if (empty($headName)) {
            return back()->withErrors(['name' => 'Nama Kepala Keluarga (KRT) wajib diisi.'])->withInput();
        }

        $validated['name'] = $headName;
        $validated['family_head_name'] = $headName;
        $validated['informant_name'] = trim($request->input('informant_name') ?: $headName);
        $validated['respondent_status'] = trim($request->input('respondent_status') ?: 'Kepala Keluarga (KRT)');
        $validated['agency'] = trim($request->input('agency') ?: 'Rumah Tangga');

        if ($request->has('is_active')) {
            $validated['is_active'] = (bool) $request->input('is_active');
            if ($validated['is_active']) {
                $validated['inactive_reason'] = null;
                $validated['inactive_notes'] = null;
            }
        }

        if (empty($validated['purpose'])) {
            if (!empty($validated['assignment_id'])) {
                $assignment = Assignment::find($validated['assignment_id']);
                $validated['purpose'] = $assignment ? $assignment->title : 'Pendataan Lapangan';
            } else {
                $validated['purpose'] = 'Pendataan Lapangan';
            }
        }

        $respondent->update($validated);

        if ($this->sheetService->isConfigured()) {
            $this->sheetService->update('respondents', $respondent->id, [
                'name' => $respondent->name,
                'family_head_name' => $respondent->family_head_name ?? $respondent->name,
                'informant_name' => $respondent->informant_name ?? $respondent->name,
                'respondent_status' => $respondent->respondent_status ?? '',
                'address' => $respondent->address,
                'phone' => $respondent->phone ?? '',
                'agency' => $respondent->agency,
                'purpose' => $respondent->purpose,
                'assignment_id' => $respondent->assignment_id ?? '',
                'officer_id' => $respondent->officer_id,
                'input_date' => $respondent->input_date->toDateString(),
                'updated_at' => now()->toISOString(),
            ]);
        }

        ActivityLog::log(
            'update',
            'respondents',
            "Memperbarui data responden: {$respondent->name}."
        );

        return back()->with('success', "Data responden '{$respondent->name}' berhasil diperbarui!");
    }

    public function deactivate(Request $request, Respondent $respondent)
    {
        $validated = $request->validate([
            'inactive_reason' => ['required', 'string', 'max:100'],
            'inactive_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'inactive_reason.required' => 'Alasan penonaktifan / penolakan sampel wajib dipilih.',
        ]);

        $respondent->update([
            'is_active' => false,
            'inactive_reason' => $validated['inactive_reason'],
            'inactive_notes' => $validated['inactive_notes'] ?? null,
        ]);

        ActivityLog::log(
            'update',
            'respondents',
            "Menonaktifkan sampel responden: {$respondent->name} (Alasan: {$validated['inactive_reason']})."
        );

        return back()->with('success', "Sampel responden '{$respondent->name}' berhasil dinonaktifkan (Alasan: {$validated['inactive_reason']}). Data lama tetap tersimpan sebagai histori penolakan.");
    }

    public function activate(Respondent $respondent)
    {
        $respondent->update([
            'is_active' => true,
            'inactive_reason' => null,
            'inactive_notes' => null,
        ]);

        ActivityLog::log(
            'update',
            'respondents',
            "Mengaktifkan kembali sampel responden: {$respondent->name}."
        );

        return back()->with('success', "Sampel responden '{$respondent->name}' berhasil diaktifkan kembali.");
    }

    public function destroy(Respondent $respondent)
    {
        $name = $respondent->name;
        $id = $respondent->id;
        $respondent->delete();

        if ($this->sheetService->isConfigured()) {
            $this->sheetService->delete('respondents', $id, true);
        }

        ActivityLog::log(
            'delete',
            'respondents',
            "Menghapus responden: {$name}."
        );

        return back()->with('success', "Data responden '{$name}' berhasil dihapus.");
    }
}

