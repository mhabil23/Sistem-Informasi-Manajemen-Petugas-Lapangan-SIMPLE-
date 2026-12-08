<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AdminNotification;
use App\Models\Assignment;
use App\Models\OfficerReport;
use App\Models\Schedule;
use App\Models\User;
use App\Services\GoogleSheetService;
use App\Services\NominatifExcelExporter;
use App\Services\SimpleExcelParser;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    protected GoogleSheetService $sheetService;
    protected SimpleExcelParser $excelParser;

    public function __construct(GoogleSheetService $sheetService, SimpleExcelParser $excelParser)
    {
        $this->sheetService = $sheetService;
        $this->excelParser = $excelParser;
    }

    /**
     * Bangun query daftar laporan sesuai filter permintaan.
     */
    private function buildFilteredReportQuery(Request $request): Builder
    {
        $query = OfficerReport::with(['user', 'assignment', 'schedule.scheduleOfficers', 'reviewer', 'attachments']);

        // Search
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('report_number', 'like', "%{$search}%")
                  ->orWhere('activity_title', 'like', "%{$search}%")
                  ->orWhere('work_description', 'like', "%{$search}%")
                  ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$search}%"));
            });
        }

        // Status Filter
        $status = $request->input('status', 'all');
        if ($status === 'unsubmitted') {
            $query->whereRaw('1 = 0');
        } elseif ($status === 'belum_nominatif') {
            $query->where('status', 'approved')->whereNominatifMarked(false);
        } elseif ($status === 'sudah_nominatif') {
            $query->where('status', 'approved')->whereNominatifMarked(true);
        } elseif ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        // Officer Filter
        if ($officerId = $request->input('officer_id')) {
            $query->where('user_id', $officerId);
        }

        // Assignment Filter
        if ($assignmentId = $request->input('assignment_id')) {
            $query->where('assignment_id', $assignmentId);
        }

        // Agenda (Schedule) Filter
        if ($scheduleId = $request->input('schedule_id')) {
            $sched = Schedule::find($scheduleId);
            if ($sched) {
                $query->where(function ($q) use ($sched) {
                    $q->where('schedule_id', $sched->id)
                      ->orWhere(function ($sq) use ($sched) {
                          $sq->whereNull('schedule_id')
                             ->where('activity_title', $sched->title);
                          if ($sched->assignment_id) {
                              $sq->where('assignment_id', $sched->assignment_id);
                          }
                      });
                });
            } else {
                $query->where('schedule_id', $scheduleId);
            }
        }

        // Date Filter
        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('activity_date', '>=', $dateFrom);
        }
        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('activity_date', '<=', $dateTo);
        }

        return $query;
    }

    public function index(Request $request)
    {
        $query = $this->buildFilteredReportQuery($request);
        $search = $request->input('search');
        $status = $request->input('status', 'all');
        $officerId = $request->input('officer_id');
        $assignmentId = $request->input('assignment_id');
        $scheduleId = $request->input('schedule_id');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        // Counters
        $totalReports = OfficerReport::count();
        $draftCount = OfficerReport::where('status', 'draft')->count();
        $submittedCount = OfficerReport::where('status', 'submitted')->count();
        $reviewingCount = OfficerReport::where('status', 'reviewing')->count();
        $revisionNeededCount = OfficerReport::where('status', 'revision_needed')->count();
        $approvedCount = OfficerReport::where('status', 'approved')->count();
        $unreadNotifCount = AdminNotification::unread()->count();

        // Deep link auto-open when Admin clicks a notification / Dashboard quick action
        if ($notifId = $request->input('notif_id')) {
            AdminNotification::where('id', (int) $notifId)
                ->where('is_read', false)
                ->update(['is_read' => true, 'read_at' => now()]);
        }

        $autoOpenReport = null;
        $autoOpenMode = null;
        if ($editId = $request->input('edit')) {
            $autoOpenReport = OfficerReport::with(['user', 'assignment', 'schedule.scheduleOfficers', 'reviewer', 'attachments'])->find((int) $editId);
            $autoOpenMode = 'edit';
            if (Auth::user()?->isAdmin()) {
                AdminNotification::markReadForReport((int) $editId);
            }
        } elseif ($inspectId = $request->input('inspect')) {
            $autoOpenReport = OfficerReport::with(['user', 'assignment', 'schedule.scheduleOfficers', 'reviewer', 'attachments'])->find((int) $inspectId);
            $autoOpenMode = 'view';
            if (Auth::user()?->isAdmin()) {
                AdminNotification::markReadForReport((int) $inspectId);
            }
        }

        $reports = $query->latest('activity_date')->latest('id')->paginate(10)->withQueryString();

        $pendingPerjadinSlots = $this->resolvePendingPerjadinSlots(
            $assignmentId ? (int) $assignmentId : null,
            $scheduleId ? (int) $scheduleId : null,
            (string) ($status ?? 'all'),
            $officerId ? (int) $officerId : null,
            trim((string) ($search ?? '')),
            $dateFrom ?: null,
            $dateTo ?: null
        );

        $officers = User::fieldStaff()->where('status', 'active')->orderBy('name')->get();
        $assignments = Assignment::orderBy('title')->get();
        $agendas = Schedule::with('assignment')->orderBy('start_time', 'desc')->get();
        $basisSettings = OfficerReport::getMasterBasisSettings();
        $pegawaiSigners = User::getPegawaiSigners();
        $savedNominatifBatches = $this->resolveSavedNominatifBatchesForView();
        $readyNominatifCount = $this->buildFilteredReportQuery($request)
            ->where('status', 'approved')
            ->get()
            ->filter(fn (OfficerReport $r) => $r->is_nominatif_marked)
            ->count();

        return view('admin.reports.index', compact(
            'reports',
            'pendingPerjadinSlots',
            'totalReports',
            'draftCount',
            'submittedCount',
            'reviewingCount',
            'revisionNeededCount',
            'approvedCount',
            'unreadNotifCount',
            'autoOpenReport',
            'autoOpenMode',
            'officers',
            'assignments',
            'agendas',
            'basisSettings',
            'pegawaiSigners',
            'savedNominatifBatches',
            'readyNominatifCount'
        ));
    }

    /**
     * Kumpulkan daftar petugas yang memiliki kuota perjadin pada jadwal terpilih namun belum mengajukan laporan.
     */
    private function resolvePendingPerjadinSlots(
        ?int $assignmentId,
        ?int $scheduleId,
        string $status,
        ?int $officerId,
        string $search,
        ?string $dateFrom,
        ?string $dateTo
    ) {
        if ((!$assignmentId && !$scheduleId && $status !== 'unsubmitted')
            || !in_array($status, ['', 'all', 'unsubmitted'], true)
        ) {
            return collect();
        }

        $schedulesQuery = Schedule::with(['assignment.assignmentOfficers.user', 'scheduleOfficers.user', 'officer'])
            ->orderByDesc('start_time');

        if ($scheduleId) {
            $schedulesQuery->where('id', $scheduleId);
        }
        if ($assignmentId) {
            $schedulesQuery->where('assignment_id', $assignmentId);
        }

        $matchingSchedules = $schedulesQuery->get();
        if ($matchingSchedules->isEmpty()) {
            return collect();
        }

        $pendingSlots = collect();

        foreach ($matchingSchedules as $sched) {
            $existingReportsByUser = OfficerReport::where(function ($q) use ($sched) {
                $q->where('schedule_id', $sched->id)
                    ->orWhere(function ($sq) use ($sched) {
                        $sq->whereNull('schedule_id')
                            ->where('activity_title', $sched->title);
                        if ($sched->assignment_id) {
                            $sq->where('assignment_id', $sched->assignment_id);
                        }
                    });
            })->get(['id', 'user_id'])->countBy('user_id');

            $activeQuotaRows = $sched->scheduleOfficers
                ->where('is_active', true)
                ->filter(fn ($row) => (int) ($row->perjadin_quota ?? 0) > 0)
                ->sortBy(fn ($row) => sprintf(
                    '%010d_%s_%010d',
                    (int) $row->user_id,
                    $row->execution_date ? $row->execution_date->format('Y-m-d') : '9999-12-31',
                    (int) $row->id
                ))
                ->values();

            // Fallback untuk jadwal lama dengan single officer_id tanpa schedule_officers
            if ($sched->scheduleOfficers->isEmpty() && $sched->officer_id && (int) ($sched->perjadin_quota ?? 1) > 0) {
                $legacyRow = new \App\Models\ScheduleOfficer([
                    'schedule_id' => $sched->id,
                    'user_id' => (int) $sched->officer_id,
                    'member_type' => in_array($sched->officer?->role, ['pegawai', 'admin', 'pimpinan'], true) ? 'organik' : 'mitra',
                    'activity_role' => $sched->officer?->field_role ?? 'PPL',
                    'perjadin_quota' => (int) ($sched->perjadin_quota ?? 1),
                    'perjadin_unit' => $sched->perjadin_unit ?? 'OK',
                    'transport_cost' => $sched->transport_cost,
                    'daily_allowance' => $sched->daily_allowance,
                    'sk_number' => $sched->sk_number,
                    'sk_date' => $sched->sk_date,
                    'sk_subject' => $sched->sk_subject,
                    'is_active' => true,
                ]);
                $legacyRow->setRelation('user', $sched->officer);
                $activeQuotaRows = collect([$legacyRow]);
            }

            $totalsByUser = $activeQuotaRows->groupBy('user_id')->map(
                fn ($rows) => $rows->sum(fn ($r) => max(0, (int) ($r->perjadin_quota ?? 0)))
            );
            $usedRemainingByUser = $existingReportsByUser->all();
            $runningIdxByUser = [];

            foreach ($activeQuotaRows as $slot) {
                $uid = (int) $slot->user_id;
                $slotQuota = max(0, (int) ($slot->perjadin_quota ?? 0));
                if ($slotQuota === 0) {
                    continue;
                }

                $totalUserQuota = (int) ($totalsByUser[$uid] ?? $slotQuota);
                $usedRem = (int) ($usedRemainingByUser[$uid] ?? 0);

                for ($k = 0; $k < $slotQuota; $k++) {
                    $runningIdxByUser[$uid] = ($runningIdxByUser[$uid] ?? 0) + 1;
                    $slotNumber = $runningIdxByUser[$uid];

                    if ($usedRem > 0) {
                        $usedRem--;
                        $usedRemainingByUser[$uid] = $usedRem;
                        continue;
                    }

                    if ($officerId && $uid !== $officerId) {
                        continue;
                    }

                    $slotDate = $slot->execution_date ?? $sched->start_time;
                    if ($dateFrom && $slotDate && $slotDate->toDateString() < $dateFrom) {
                        continue;
                    }
                    if ($dateTo && $slotDate && $slotDate->toDateString() > $dateTo) {
                        continue;
                    }

                    $slotUser = $slot->user;
                    $destLoc = (string) ($slot->resolvedDestinationLocation($sched) ?? '');
                    $stNum = trim((string) ($slot->st_number ?? ''));
                    $skNum = trim((string) ($slot->sk_number ?: ($sched->sk_number ?? '')));

                    if ($search !== '') {
                        $haystack = strtolower(implode(' ', array_filter([
                            $slotUser?->name,
                            $slotUser?->nip,
                            $slotUser?->nik,
                            $sched->title,
                            $sched->assignment?->title,
                            $destLoc,
                            $stNum,
                            $skNum,
                        ])));
                        if (!str_contains($haystack, strtolower($search))) {
                            continue;
                        }
                    }

                    $unit = strtoupper((string) ($slot->perjadin_unit ?? ($sched->perjadin_unit ?? 'OK')));
                    $pendingSlots->push([
                        'schedule' => $sched,
                        'schedule_officer' => $slot,
                        'user' => $slotUser,
                        'assignment' => $sched->assignment,
                        'activity_date' => $slotDate,
                        'slot_number' => $slotNumber,
                        'total_user_quota' => $totalUserQuota,
                        'perjadin_unit' => $unit,
                        'transport_cost' => $slot->resolvedTransportCost($sched),
                        'daily_allowance' => $slot->resolvedDailyAllowance($sched),
                        'destination_location' => $destLoc,
                        'st_number' => $stNum !== '' ? $stNum : null,
                        'st_date' => $slot->st_date,
                        'st_subject' => $slot->st_subject,
                        'sk_number' => $skNum !== '' ? $skNum : null,
                        'sk_date' => $slot->sk_date ?? $sched->sk_date,
                        'sk_subject' => $slot->sk_subject ?: $sched->sk_subject,
                        'activity_role' => strtoupper((string) ($slot->activity_role ?: ($slotUser?->field_role ?? 'PPL'))),
                        'member_type' => $slot->member_type ?: (in_array($slotUser?->role, ['pegawai', 'admin', 'pimpinan'], true) ? 'organik' : 'mitra'),
                    ]);
                }
            }
        }

        return $pendingSlots;
    }

    public function updateBasisSettings(Request $request)
    {
        $validated = $request->validate([
            'basis_dipa' => ['required', 'string', 'max:1000'],
            'st_number' => ['required', 'string', 'max:150'],
            'st_date' => ['required', 'date'],
            'basis_st' => ['nullable', 'string', 'max:1000'],
        ], [
            'basis_dipa.required' => '1. DIPA Satuan Kerja wajib diisi.',
            'st_number.required' => '2a. Nomor Surat Tugas wajib diisi.',
            'st_date.required' => '2b. Tanggal Surat Tugas wajib diisi.',
        ]);

        OfficerReport::saveMasterBasisSettings($validated);

        ActivityLog::log(
            'update',
            'reports',
            "Admin memperbarui pengaturan default B. Dasar Pelaksanaan (ST: {$validated['st_number']})."
        );

        return back()->with('success', 'Pengaturan default B. Dasar Pelaksanaan (DIPA & Surat Tugas) berhasil disimpan dan otomatis diterapkan pada pengisian laporan petugas!');
    }

    public function show(OfficerReport $report)
    {
        $report->load(['user', 'assignment', 'schedule.scheduleOfficers', 'reviewer', 'attachments']);

        return response()->json([
            'success' => true,
            'report' => $report,
        ]);
    }

    public function downloadPdf(OfficerReport $report)
    {
        $report->load(['user', 'assignment', 'schedule.scheduleOfficers', 'attachments']);

        $pdf = Pdf::loadView('pdf.officer_report', compact('report'))->setPaper('a4', 'portrait');
        $filename = 'Laporan-Perjalanan-Dinas-' . str_replace(['/', '\\'], '-', $report->report_number ?: ('LAP-' . $report->id)) . '.pdf';

        return $pdf->download($filename);
    }

    public function previewPdf(OfficerReport $report)
    {
        $report->load(['user', 'assignment', 'schedule.scheduleOfficers', 'attachments']);

        $pdf = Pdf::loadView('pdf.officer_report', compact('report'))->setPaper('a4', 'portrait');
        $filename = 'Laporan-Perjalanan-Dinas-' . str_replace(['/', '\\'], '-', $report->report_number ?: ('LAP-' . $report->id)) . '.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Admin mengedit seluruh inputan laporan perjadin milik petugas (dan opsional langsung ACC).
     */
    public function update(Request $request, OfficerReport $report)
    {
        $validated = $request->validate([
            'officer_name' => ['required', 'string', 'max:255'],
            'id_type' => ['nullable', 'string', 'in:NIK,NIP'],
            'officer_nip' => ['nullable', 'string', 'max:100'],
            'officer_rank' => ['nullable', 'string', 'max:100'],
            'officer_position' => ['nullable', 'string', 'max:150'],
            'basis_dipa' => ['nullable', 'string', 'max:1000'],
            'st_number' => ['nullable', 'string', 'max:150'],
            'st_date' => ['nullable', 'date'],
            'basis_st' => ['nullable', 'string', 'max:1000'],
            'assignment_id' => ['nullable', 'exists:assignments,id'],
            'activity_title' => ['required', 'string', 'max:255'],
            'activity_location' => ['nullable', 'string', 'max:255'],
            'destination_purpose' => ['nullable', 'string', 'max:500'],
            'activity_date' => ['required', 'date'],
            'work_description' => ['required', 'string'],
            'obstacles' => ['nullable', 'string'],
            'solutions' => ['nullable', 'string'],
            'recommendations' => ['nullable', 'string'],
            'signing_city' => ['nullable', 'string', 'max:100'],
            'signing_date' => ['nullable', 'date'],
            'include_vehicle_statement' => ['nullable'],
            'expense_descriptions.*' => ['nullable', 'string', 'max:500'],
            'expense_amounts.*' => ['nullable', 'numeric', 'min:0'],
            'ppk_name' => ['nullable', 'string', 'max:150'],
            'ppk_nip' => ['nullable', 'string', 'max:50'],
            'delete_attachment_ids' => ['nullable', 'array'],
            'delete_attachment_ids.*' => ['integer'],
            'after_action' => ['nullable', Rule::in(['save', 'approve', 'revision_needed'])],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'officer_name.required' => 'Nama pelaksana wajib diisi.',
            'activity_title.required' => 'Judul kegiatan wajib diisi.',
            'activity_date.required' => 'Tanggal pelaksanaan wajib diisi.',
            'work_description.required' => 'Uraian hasil perjalanan dinas wajib diisi.',
        ]);

        $stNumber = trim((string) ($validated['st_number'] ?? '')) ?: $report->st_number;
        $stDate = !empty($validated['st_date']) ? $validated['st_date'] : ($report->st_date ? $report->st_date->format('Y-m-d') : null);
        $basisSt = trim((string) ($validated['basis_st'] ?? ''));
        if ($basisSt === '' && !empty($stNumber)) {
            $basisSt = OfficerReport::formatBasisSt($stNumber, $stDate);
        }

        $expenseItems = OfficerReport::buildExpenseItems(
            (array) $request->input('expense_descriptions', []),
            (array) $request->input('expense_amounts', [])
        );

        $report->update([
            'officer_name' => $validated['officer_name'],
            'id_type' => $validated['id_type'] ?? ($report->id_type ?? 'NIK'),
            'officer_nip' => $validated['officer_nip'] ?? $report->officer_nip,
            'officer_rank' => $validated['officer_rank'] ?? $report->officer_rank,
            'officer_position' => User::normalizePosition($validated['officer_position'] ?? $report->officer_position, $report->user?->role) ?? $report->resolved_officer_position,
            'basis_dipa' => trim((string) ($validated['basis_dipa'] ?? '')) ?: $report->basis_dipa,
            'st_number' => $stNumber,
            'st_date' => $stDate,
            'basis_st' => $basisSt ?: $report->basis_st,
            'assignment_id' => !empty($validated['assignment_id']) ? (int) $validated['assignment_id'] : null,
            'activity_title' => $validated['activity_title'],
            'activity_location' => $validated['activity_location'] ?? $report->activity_location,
            'destination_purpose' => $validated['destination_purpose'] ?? $report->destination_purpose,
            'duration_text' => 'Selama 1 (satu) Hari',
            'activity_date' => $validated['activity_date'],
            'work_description' => $validated['work_description'],
            'obstacles' => $validated['obstacles'] ?? $report->obstacles,
            'solutions' => $validated['solutions'] ?? $report->solutions,
            'recommendations' => $validated['recommendations'] ?? ($report->recommendations ?? '-'),
            'signing_city' => !empty($validated['signing_city']) ? $validated['signing_city'] : ($report->signing_city ?? 'Lasusua'),
            'signing_date' => !empty($validated['signing_date']) ? $validated['signing_date'] : $report->resolved_signing_date,
            'include_vehicle_statement' => $request->boolean('include_vehicle_statement'),
            'expense_items' => !empty($expenseItems) ? $expenseItems : $report->expense_items,
            'ppk_name' => !empty($validated['ppk_name']) ? $validated['ppk_name'] : ($report->ppk_name ?? 'Hidayatullah, SE'),
            'ppk_nip' => !empty($validated['ppk_nip']) ? $validated['ppk_nip'] : ($report->ppk_nip ?? '198510292011011009'),
        ]);

        $report->deleteAttachmentsByIds((array) $request->input('delete_attachment_ids', []));

        if (($validated['after_action'] ?? 'save') === 'approve') {
            $report->refresh();
            if ($report->hasMissingRequiredReceipt()) {
                return back()->with('error', 'Perubahan isi laporan disimpan, namun belum dapat di-ACC karena biaya translok melebihi Rp 170.000 dan bukti nota/kuitansi belum dilampirkan.');
            }
            $this->applyApproval($report, $validated['admin_notes'] ?? null, true);

            return back()->with('success', "Inputan laporan '{$report->activity_title}' berhasil diperbarui dan langsung di-ACC! Petugas kini dapat mengunduh PDF.");
        }

        if (($validated['after_action'] ?? 'save') === 'revision_needed') {
            $notesInput = trim((string) ($validated['admin_notes'] ?? ''));
            $report->update([
                'status' => 'revision_needed',
                'admin_notes' => $notesInput !== '' ? $notesInput : null,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);

            AdminNotification::markReadForReport($report->id);
            $report->notifyOfficerDecision(Auth::id());

            if ($this->sheetService->isConfigured()) {
                $this->sheetService->update('officer_reports', $report->id, [
                    'activity_date' => $report->activity_date->toDateString(),
                    'activity_title' => $report->activity_title,
                    'work_description' => $report->work_description,
                    'status' => $report->status,
                    'admin_notes' => $report->admin_notes ?? '',
                    'reviewed_by' => Auth::id(),
                    'reviewed_at' => now()->toISOString(),
                    'updated_at' => now()->toISOString(),
                ]);
            }

            $officerName = $report->user ? $report->user->name : ($report->officer_name ?? '-');
            ActivityLog::log(
                'review',
                'reports',
                "Admin menolak/mengembalikan laporan '{$report->activity_title}' milik {$officerName} untuk diperbaiki."
            );

            return back()->with('success', "Laporan '{$report->activity_title}' berhasil dikembalikan ke petugas dengan status Perlu Diperbaiki.");
        }

        if (array_key_exists('admin_notes', $validated)) {
            $notesSave = trim((string) ($validated['admin_notes'] ?? ''));
            $report->update([
                'admin_notes' => $notesSave !== '' ? $notesSave : null,
            ]);
        }

        if ($this->sheetService->isConfigured()) {
            $this->sheetService->update('officer_reports', $report->id, [
                'activity_date' => $report->activity_date->toDateString(),
                'activity_title' => $report->activity_title,
                'work_description' => $report->work_description,
                'status' => $report->status,
                'updated_at' => now()->toISOString(),
            ]);
        }

        $officerName = $report->user ? $report->user->name : ($report->officer_name ?? '-');
        ActivityLog::log(
            'update',
            'reports',
            "Admin mengedit inputan laporan '{$report->activity_title}' milik {$officerName}."
        );

        return back()->with('success', "Inputan laporan '{$report->activity_title}' berhasil diperbarui oleh Admin!");
    }

    /**
     * Quick 1-click ACC / Persetujuan Laporan Perjadin oleh Admin.
     */
    public function approve(Request $request, OfficerReport $report)
    {
        $validated = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($report->hasMissingRequiredReceipt()) {
            return back()->with('error', "Laporan '{$report->activity_title}' tidak dapat di-ACC karena biaya translok melebihi Rp 170.000 dan bukti nota/kuitansi belum dilampirkan. Silakan lengkapi di menu Edit terlebih dahulu.");
        }

        $this->applyApproval($report, $validated['admin_notes'] ?? null);
        $this->flashReadyNominatifBatches([$report->id]);

        $msg = "Laporan '{$report->activity_title}' telah di-ACC (Disetujui). Petugas sekarang dapat mengunduh PDF resmi.";
        if ($report->is_nominatif_marked) {
            $msg .= ' Laporan bertanda Nominatif kini siap diunduh lewat tombol Download Daftar Nominatif.';
        }

        return back()->with('success', $msg);
    }

    public function review(Request $request, OfficerReport $report)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['reviewing', 'revision_needed', 'approved'])],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
            'basis_dipa' => ['nullable', 'string', 'max:1000'],
            'st_number' => ['nullable', 'string', 'max:150'],
            'st_date' => ['nullable', 'date'],
            'basis_st' => ['nullable', 'string', 'max:1000'],
        ], [
            'status.required' => 'Status verifikasi laporan wajib dipilih.',
        ]);

        if ($validated['status'] === 'approved' && $report->hasMissingRequiredReceipt()) {
            return back()->with('error', "Laporan '{$report->activity_title}' tidak dapat di-ACC karena biaya translok melebihi Rp 170.000 dan bukti nota/kuitansi belum dilampirkan.");
        }

        $stNumber = array_key_exists('st_number', $validated) ? trim((string) $validated['st_number']) : $report->st_number;
        $stDate = array_key_exists('st_date', $validated) ? $validated['st_date'] : $report->st_date;
        $basisSt = array_key_exists('basis_st', $validated) ? trim((string) $validated['basis_st']) : $report->basis_st;
        if (empty($basisSt) && !empty($stNumber)) {
            $basisSt = OfficerReport::formatBasisSt($stNumber, $stDate ? substr((string) $stDate, 0, 10) : null);
        }

        $report->update([
            'status' => $validated['status'],
            'admin_notes' => $validated['admin_notes'] ?? null,
            'basis_dipa' => array_key_exists('basis_dipa', $validated) && trim((string) $validated['basis_dipa']) !== ''
                ? trim((string) $validated['basis_dipa'])
                : $report->basis_dipa,
            'st_number' => $stNumber ?: $report->st_number,
            'st_date' => $stDate ?: $report->st_date,
            'basis_st' => $basisSt ?: $report->basis_st,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        if ($this->sheetService->isConfigured()) {
            $this->sheetService->update('officer_reports', $report->id, [
                'status' => $report->status,
                'admin_notes' => $report->admin_notes ?? '',
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now()->toISOString(),
                'updated_at' => now()->toISOString(),
            ]);
        }

        $statusText = match ($validated['status']) {
            'approved' => 'menyetujui (ACC)',
            'revision_needed' => 'mengembalikan dengan catatan revisi',
            'reviewing' => 'memindahkan ke tahap pemeriksaan',
            default => 'memperbarui status',
        };

        if (in_array($validated['status'], ['approved', 'revision_needed'], true)) {
            AdminNotification::markReadForReport($report->id);
            $report->notifyOfficerDecision(Auth::id());
        }
        if ($validated['status'] === 'approved') {
            $this->flashReadyNominatifBatches([$report->id]);
        }

        ActivityLog::log(
            'review',
            'reports',
            "Admin {$statusText} laporan '{$report->activity_title}' milik " . ($report->user ? $report->user->name : '-') . '.'
        );

        return back()->with('success', "Status laporan berhasil diperbarui menjadi {$report->status_label}!");
    }

    public function destroy(OfficerReport $report)
    {
        $title = $report->activity_title;
        $id = $report->id;
        $report->forceDeleteWithCleanup();

        if ($this->sheetService->isConfigured()) {
            $this->sheetService->delete('officer_reports', $id, true);
        }

        ActivityLog::log(
            'delete',
            'reports',
            "Menghapus permanen laporan kegiatan: {$title}."
        );

        return back()->with('success', "Laporan '{$title}' berhasil dihapus permanen dari database.");
    }

    /**
     * Aksi massal (pilih lebih dari satu laporan perjadin via checkbox).
     */
    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['approve', 'delete', 'unmark_nominatif'])],
            'report_ids' => ['required', 'array', 'min:1'],
            'report_ids.*' => ['integer', 'exists:officer_reports,id'],
        ], [
            'report_ids.required' => 'Pilih minimal satu laporan untuk melakukan aksi massal.',
            'report_ids.min' => 'Pilih minimal satu laporan untuk melakukan aksi massal.',
        ]);

        $action = $validated['action'];
        $reportIds = array_unique($validated['report_ids']);
        $reports = OfficerReport::whereIn('id', $reportIds)->get();
        $affectedCount = 0;
        $msg = '';

        switch ($action) {
            case 'approve':
                $skippedReceiptCount = 0;
                $approvedIds = [];
                foreach ($reports as $report) {
                    if ($report->hasMissingRequiredReceipt()) {
                        $skippedReceiptCount++;
                        continue;
                    }
                    $this->applyApproval($report);
                    $approvedIds[] = $report->id;
                    $affectedCount++;
                }
                $this->flashReadyNominatifBatches($approvedIds);
                $msg = "Sebanyak {$affectedCount} laporan perjalanan dinas berhasil di-ACC (Disetujui)!";
                if ($skippedReceiptCount > 0) {
                    $msg .= " ({$skippedReceiptCount} laporan dilewati karena biaya translok > Rp 170.000 belum melampirkan bukti nota/kuitansi).";
                }
                break;

            case 'delete':
                foreach ($reports as $report) {
                    $id = $report->id;
                    $report->forceDeleteWithCleanup();
                    if ($this->sheetService->isConfigured()) {
                        $this->sheetService->delete('officer_reports', $id, true);
                    }
                    $affectedCount++;
                }
                $msg = "Sebanyak {$affectedCount} laporan perjalanan dinas berhasil dihapus permanen dari database.";
                break;

            case 'unmark_nominatif':
                $affectedCount = OfficerReport::unmarkNominatifIds($reportIds);
                ActivityLog::log(
                    'update',
                    'reports',
                    "Membatalkan status Nominatif pada {$affectedCount} laporan perjadin terpilih."
                );
                $msg = $affectedCount > 0
                    ? "Tanda Nominatif pada {$affectedCount} laporan berhasil dibatalkan. Silakan pilih ulang jika ingin generate ulang Daftar Nominatif."
                    : 'Laporan yang dipilih memang belum bertanda Nominatif.';
                break;
        }

        return back()->with('success', $msg);
    }

    private function applyApproval(OfficerReport $report, ?string $adminNotes = null, bool $alsoEdited = false): void
    {
        $previousStatus = $report->status;
        $finalNotes = $adminNotes !== null && trim($adminNotes) !== ''
            ? trim($adminNotes)
            : ($previousStatus === 'revision_needed' ? null : $report->admin_notes);

        $report->update([
            'status' => 'approved',
            'admin_notes' => $finalNotes,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        AdminNotification::markReadForReport($report->id);
        $report->notifyOfficerDecision(Auth::id());

        if ($this->sheetService->isConfigured()) {
            $this->sheetService->update('officer_reports', $report->id, [
                'status' => $report->status,
                'admin_notes' => $report->admin_notes ?? '',
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now()->toISOString(),
                'updated_at' => now()->toISOString(),
            ]);
        }

        $officerName = $report->user ? $report->user->name : ($report->officer_name ?? '-');
        $actionLabel = $alsoEdited ? 'mengedit dan menyetujui (ACC)' : 'menyetujui (ACC)';
        ActivityLog::log(
            'review',
            'reports',
            "Admin {$actionLabel} laporan '{$report->activity_title}' milik {$officerName}."
        );
    }

    /**
     * Unduh data Daftar Laporan Kegiatan Lapangan ke Excel (.xlsx) sesuai filter aktif.
     */
    public function exportExcel(Request $request)
    {
        $reports = $this->buildFilteredReportQuery($request)
            ->latest('activity_date')
            ->latest('id')
            ->get();

        $headersList = [
            'No.',
            'Nomor Laporan',
            'Nama Pelaksana',
            'NIP / NIK',
            'Pangkat/Golongan',
            'Jabatan',
            'Kegiatan Induk',
            'Agenda / Jadwal',
            'Tanggal Pelaksanaan (YYYY-MM-DD)',
            'Lokasi Asal',
            'Lokasi Tujuan',
            'Maksud Tujuan Perjalanan',
            'Nomor Surat Tugas',
            'Tanggal Surat Tugas (YYYY-MM-DD)',
            'DIPA Satuan Kerja',
            'Uraian Hasil Kegiatan',
            'Kendala',
            'Solusi',
            'Rekomendasi',
            'Total Pengeluaran (Rp)',
            'Status Laporan (Diajukan / Dalam Pemeriksaan / Perlu Revisi / Disetujui / Draft)',
            'Catatan Admin',
        ];

        $rows = [];
        foreach ($reports as $idx => $rep) {
            $rows[] = [
                $idx + 1,
                $rep->report_number ?: ('LAP-' . $rep->id),
                $rep->resolved_officer_name,
                $rep->resolved_officer_nik,
                $rep->resolved_officer_rank,
                $rep->resolved_officer_position,
                $rep->assignment?->title ?: '-',
                $rep->activity_title ?: '-',
                $rep->activity_date ? $rep->activity_date->format('Y-m-d') : '-',
                $rep->origin_location ?: '-',
                $rep->activity_location ?: ($rep->destination_location ?: '-'),
                $rep->destination_purpose ?: '-',
                $rep->st_number ?: '-',
                $rep->st_date ? $rep->st_date->format('Y-m-d') : '-',
                $rep->basis_dipa ?: '-',
                $rep->work_description ?: '-',
                $rep->obstacles ?: '-',
                $rep->solutions ?: '-',
                $rep->recommendations ?: '-',
                (string) $rep->total_expense,
                $rep->status_label,
                $rep->admin_notes ?: '-',
            ];
        }

        $colWidths = [6, 18, 28, 20, 22, 26, 28, 30, 20, 22, 22, 32, 26, 20, 36, 40, 26, 26, 26, 18, 24, 30];
        $tmpPath = tempnam(sys_get_temp_dir(), 'exp_reports_') . '.xlsx';
        $this->excelParser->createSimpleXlsx($tmpPath, $headersList, $rows, 'Laporan Perjadin', $colWidths);

        $fileName = 'Laporan_Perjadin_' . now()->format('Ymd_His') . '.xlsx';

        ActivityLog::log(
            'export',
            'reports',
            "Mengunduh data Excel laporan perjadin ({$reports->count()} baris)."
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
     * Validasi payload Daftar Nominatif untuk simpan draft/tanda maupun ekspor Excel.
     *
     * @return array<string, mixed>
     */
    private function validateNominatifPayload(Request $request): array
    {
        return $request->validate([
            'batch_id' => ['nullable', 'string', 'max:64'],
            'schedule_id' => ['nullable', 'integer'],
            'report_ids' => ['required', 'array', 'min:1'],
            'report_ids.*' => ['integer', 'exists:officer_reports,id'],
            'title_text' => ['required', 'string', 'max:500'],
            'st_text' => ['nullable', 'string', 'max:500'],
            'program_text' => ['nullable', 'string', 'max:300'],
            'kegiatan_text' => ['nullable', 'string', 'max:300'],
            'kro_text' => ['nullable', 'string', 'max:300'],
            'ro_text' => ['nullable', 'string', 'max:300'],
            'komponen_text' => ['nullable', 'string', 'max:300'],
            'sub_komponen_text' => ['nullable', 'string', 'max:300'],
            'akun_text' => ['nullable', 'string', 'max:300'],
            'bulan_text' => ['nullable', 'string', 'max:100'],
            'kabupaten_text' => ['nullable', 'string', 'max:150'],
            'mak_code' => ['nullable', 'string', 'max:100'],
            'nomor_daftar' => ['nullable', 'string', 'max:100'],
            'signing_place_date' => ['nullable', 'string', 'max:150'],
            'treasurer_name' => ['nullable', 'string', 'max:150'],
            'treasurer_nip' => ['nullable', 'string', 'max:50'],
            'ppk_name' => ['nullable', 'string', 'max:150'],
            'ppk_nip' => ['nullable', 'string', 'max:50'],
            'maker_name' => ['nullable', 'string', 'max:150'],
            'maker_nip' => ['nullable', 'string', 'max:50'],
            'rows' => ['nullable', 'array'],
            'rows.*.name' => ['nullable', 'string', 'max:255'],
            'rows.*.rate' => ['nullable', 'numeric', 'min:0'],
            'rows.*.qty' => ['nullable', 'integer', 'min:1'],
            'rows.*.pph' => ['nullable', 'numeric', 'min:0'],
            'rows.*.bank_name' => ['nullable', 'string', 'max:100'],
            'rows.*.bank_account' => ['nullable', 'string', 'max:100'],
        ], [
            'report_ids.required' => 'Pilih minimal 1 laporan perjadin terlebih dahulu untuk dimasukkan ke Daftar Nominatif.',
            'report_ids.min' => 'Pilih minimal 1 laporan perjadin terlebih dahulu.',
            'title_text.required' => 'Judul Daftar Nominatif wajib diisi.',
        ]);
    }

    /**
     * @param array<string, mixed> $validated
     * @return array<string, string>
     */
    private function buildNominatifMeta(array $validated): array
    {
        return [
            'title_text' => trim((string) $validated['title_text']),
            'st_text' => trim((string) ($validated['st_text'] ?? '')),
            'program_text' => trim((string) ($validated['program_text'] ?? '')),
            'kegiatan_text' => trim((string) ($validated['kegiatan_text'] ?? '')),
            'kro_text' => trim((string) ($validated['kro_text'] ?? '')),
            'ro_text' => trim((string) ($validated['ro_text'] ?? '')),
            'komponen_text' => trim((string) ($validated['komponen_text'] ?? '')),
            'sub_komponen_text' => trim((string) ($validated['sub_komponen_text'] ?? '')),
            'akun_text' => trim((string) ($validated['akun_text'] ?? '')),
            'bulan_text' => trim((string) ($validated['bulan_text'] ?? '')),
            'kabupaten_text' => trim((string) ($validated['kabupaten_text'] ?? 'Kolaka Utara')),
            'mak_code' => trim((string) ($validated['mak_code'] ?? '')),
            'nomor_daftar' => trim((string) ($validated['nomor_daftar'] ?? '')),
            'signing_place_date' => trim((string) ($validated['signing_place_date'] ?? ('Lasusua, ' . now()->locale('id')->translatedFormat('j F Y')))),
            'treasurer_name' => trim((string) ($validated['treasurer_name'] ?? 'Nasrullah, A.Md.Stat.')),
            'treasurer_nip' => trim((string) ($validated['treasurer_nip'] ?? '199406092022031007')),
            'ppk_name' => trim((string) ($validated['ppk_name'] ?? 'Hidayatullah, SE')),
            'ppk_nip' => trim((string) ($validated['ppk_nip'] ?? '198510292011011009')),
            'maker_name' => trim((string) ($validated['maker_name'] ?? (Auth::user()?->name ?? ''))),
            'maker_nip' => trim((string) ($validated['maker_nip'] ?? (Auth::user()?->nik ?? ''))),
        ];
    }

    /**
     * @param array<int|string, mixed> $rawRows
     * @return array<int, array<string, mixed>>
     */
    private function normalizeNominatifRowOverrides(array $rawRows): array
    {
        $normalized = [];
        foreach ($rawRows as $id => $row) {
            if (!is_array($row)) {
                continue;
            }
            $rid = (int) $id;
            if ($rid <= 0) {
                continue;
            }
            $normalized[$rid] = [
                'name' => trim((string) ($row['name'] ?? '')),
                'rate' => isset($row['rate']) && $row['rate'] !== '' ? (int) round((float) $row['rate']) : null,
                'qty' => isset($row['qty']) && $row['qty'] !== '' ? max(1, (int) $row['qty']) : 1,
                'pph' => isset($row['pph']) && $row['pph'] !== '' ? (int) round((float) $row['pph']) : 0,
                'bank_name' => trim((string) ($row['bank_name'] ?? '')),
                'bank_account' => trim((string) ($row['bank_account'] ?? '')),
            ];
        }

        return $normalized;
    }

    /**
     * @param \Illuminate\Support\Collection<int, OfficerReport> $reports
     * @param array<int, array<string, mixed>> $rowOverrides
     * @return array<int, array<string, mixed>>
     */
    private function buildNominatifExcelRows($reports, array $rowOverrides): array
    {
        $excelRows = [];
        foreach ($reports as $rep) {
            $override = is_array($rowOverrides[$rep->id] ?? null) ? $rowOverrides[$rep->id] : [];
            $excelRows[] = [
                'name' => trim((string) ($override['name'] ?? '')) !== '' ? trim((string) $override['name']) : $rep->resolved_officer_name,
                'rate' => isset($override['rate']) && $override['rate'] !== '' && $override['rate'] !== null
                    ? (int) round((float) $override['rate'])
                    : (int) $rep->total_expense,
                'qty' => isset($override['qty']) && $override['qty'] !== '' ? max(1, (int) $override['qty']) : 1,
                'pph' => isset($override['pph']) && $override['pph'] !== '' ? (int) round((float) $override['pph']) : 0,
                'bank_name' => trim((string) ($override['bank_name'] ?? '')),
                'bank_account' => trim((string) ($override['bank_account'] ?? '')),
            ];
        }

        return $excelRows;
    }

    private function streamNominatifWorkbook(NominatifExcelExporter $exporter, array $meta, array $excelRows)
    {
        $baseTmpPath = tempnam(sys_get_temp_dir(), 'nom_perjadin_');
        if ($baseTmpPath === false) {
            throw new \RuntimeException('Tidak dapat membuat file sementara Excel.');
        }
        $tmpPath = $baseTmpPath . '.xlsx';
        @unlink($baseTmpPath);
        $exporter->export($tmpPath, $meta, $excelRows);

        $slug = \Illuminate\Support\Str::slug(mb_substr((string) ($meta['title_text'] ?? 'Perjadin'), 0, 40), '_');
        $fileName = 'Daftar_Nominatif_' . ($slug ?: 'Perjadin') . '_' . now()->format('Ymd_His') . '.xlsx';

        return response()->download($tmpPath, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function resolveSavedNominatifBatchesForView(): array
    {
        $rawBatches = OfficerReport::getSavedNominatifBatches();
        if (empty($rawBatches)) {
            return [];
        }

        $allIds = [];
        foreach ($rawBatches as $batch) {
            foreach (($batch['report_ids'] ?? []) as $rid) {
                $allIds[(int) $rid] = true;
            }
        }
        $reportsById = OfficerReport::with(['user', 'assignment', 'schedule.scheduleOfficers'])
            ->whereIn('id', array_keys($allIds))
            ->get()
            ->keyBy('id');

        $enriched = [];
        foreach ($rawBatches as $batch) {
            $members = [];
            $readyCount = 0;
            $pendingAccCount = 0;
            $unmarkedCount = 0;

            foreach (($batch['report_ids'] ?? []) as $rid) {
                $rep = $reportsById->get((int) $rid);
                if (!$rep) {
                    continue;
                }
                $isApproved = $rep->status === 'approved';
                $isMarked = $rep->is_nominatif_marked;
                if ($isApproved && $isMarked) {
                    $readyCount++;
                } elseif (!$isApproved && $isMarked) {
                    $pendingAccCount++;
                } else {
                    $unmarkedCount++;
                }

                $members[] = [
                    'id' => $rep->id,
                    'report_number' => $rep->report_number ?: ('#' . $rep->id),
                    'name' => $rep->resolved_officer_name,
                    'status' => $rep->status,
                    'status_label' => $rep->status_label,
                    'is_approved' => $isApproved,
                    'is_nominatif_marked' => $isMarked,
                    'total_expense' => (int) $rep->total_expense,
                    'activity_date' => $rep->activity_date ? $rep->activity_date->format('Y-m-d') : '',
                    'activity_title' => $rep->activity_title,
                ];
            }

            if (empty($members)) {
                continue;
            }

            $enriched[] = array_merge($batch, [
                'members' => $members,
                'total_count' => count($members),
                'ready_count' => $readyCount,
                'pending_acc_count' => $pendingAccCount,
                'unmarked_count' => $unmarkedCount,
            ]);
        }

        return $enriched;
    }

    /**
     * @param array<int, int> $approvedReportIds
     */
    private function flashReadyNominatifBatches(array $approvedReportIds): void
    {
        if (empty($approvedReportIds)) {
            return;
        }

        $ready = OfficerReport::findReadyNominatifBatchesForReportIds($approvedReportIds);
        if (empty($ready)) {
            return;
        }

        $batchesWithUrls = array_map(fn (array $b) => array_merge($b, [
            'download_url' => route('admin.reports.nominatif.download-batch', $b['id']),
        ]), $ready);

        session()->flash('nominatif_ready_batches', $batchesWithUrls);
    }

    /**
     * Simpan rancangan Daftar Nominatif & tandai laporan terpilih sebagai "Nominatif" (bisa dilakukan sebelum ACC).
     */
    public function saveNominatif(Request $request)
    {
        $validated = $this->validateNominatifPayload($request);
        $reportIds = array_values(array_unique(array_map('intval', $validated['report_ids'])));
        $selectedReports = OfficerReport::whereIn('id', $reportIds)
            ->orderBy('activity_date')
            ->orderBy('id')
            ->get();

        if ($selectedReports->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Laporan perjadin yang dipilih tidak ditemukan.',
            ], 404);
        }

        $meta = $this->buildNominatifMeta($validated);
        $rowOverrides = $this->normalizeNominatifRowOverrides($validated['rows'] ?? []);
        $batch = OfficerReport::saveNominatifBatch([
            'id' => $validated['batch_id'] ?? null,
            'schedule_id' => $validated['schedule_id'] ?? ($selectedReports->first()?->schedule_id),
            'report_ids' => $selectedReports->pluck('id')->all(),
            'meta' => $meta,
            'rows' => $rowOverrides,
            'created_by' => Auth::id(),
        ]);

        $readyCount = $selectedReports->where('status', 'approved')->count();
        $pendingCount = $selectedReports->count() - $readyCount;

        ActivityLog::log(
            'update',
            'reports',
            "Menyimpan Daftar Nominatif '{$meta['title_text']}' ({$selectedReports->count()} laporan, {$readyCount} sudah ACC)."
        );

        $msg = $readyCount > 0
            ? "Daftar Nominatif tersimpan & {$selectedReports->count()} laporan ditandai Nominatif ({$readyCount} sudah ACC siap download, {$pendingCount} menunggu ACC)."
            : "Daftar Nominatif tersimpan & {$selectedReports->count()} laporan ditandai Nominatif. File Excel otomatis aktif & siap diunduh setelah laporan di-ACC.";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'batch_id' => $batch['id'],
                'ready_count' => $readyCount,
                'pending_acc_count' => $pendingCount,
                'download_url' => $readyCount > 0 ? route('admin.reports.nominatif.download-batch', $batch['id']) : null,
                'message' => $msg,
            ]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Generate & download Excel Daftar Nominatif Perjadin (.xlsx) hanya untuk laporan yang sudah berstatus ACC + Nominatif.
     */
    public function exportNominatifExcel(Request $request, NominatifExcelExporter $exporter)
    {
        $validated = $this->validateNominatifPayload($request);
        $reportIds = array_values(array_unique(array_map('intval', $validated['report_ids'])));
        $selectedReports = OfficerReport::with(['user', 'assignment', 'schedule.scheduleOfficers'])
            ->whereIn('id', $reportIds)
            ->orderBy('activity_date')
            ->orderBy('id')
            ->get();

        if ($selectedReports->isEmpty()) {
            return response()->json(['message' => 'Laporan perjadin yang dipilih tidak ditemukan.'], 404);
        }

        $meta = $this->buildNominatifMeta($validated);
        $rowOverrides = $this->normalizeNominatifRowOverrides($validated['rows'] ?? []);
        OfficerReport::saveNominatifBatch([
            'id' => $validated['batch_id'] ?? null,
            'schedule_id' => $validated['schedule_id'] ?? ($selectedReports->first()?->schedule_id),
            'report_ids' => $selectedReports->pluck('id')->all(),
            'meta' => $meta,
            'rows' => $rowOverrides,
            'created_by' => Auth::id(),
        ]);

        $approvedReports = $selectedReports->filter(fn (OfficerReport $r) => $r->status === 'approved')->values();
        if ($approvedReports->isEmpty()) {
            $warnMsg = 'Daftar Nominatif sudah disimpan & laporan ditandai Nominatif, namun belum ada laporan yang berstatus ACC sehingga Excel belum bisa diunduh.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'saved' => true, 'message' => $warnMsg], 422);
            }

            return back()->with('warning', $warnMsg);
        }

        $excelRows = $this->buildNominatifExcelRows($approvedReports, $rowOverrides);

        ActivityLog::log(
            'export',
            'reports',
            "Men-generate Daftar Nominatif Perjadin ({$approvedReports->count()} laporan berstatus ACC) dan menandai status nominatif."
        );

        return $this->streamNominatifWorkbook($exporter, $meta, $excelRows);
    }

    /**
     * Unduh file Excel dari Daftar Nominatif tersimpan (hanya memasukkan laporan yang sudah ACC & masih bertanda Nominatif).
     */
    public function downloadSavedNominatifExcel(string $batchId, NominatifExcelExporter $exporter)
    {
        $batch = OfficerReport::findSavedNominatifBatch($batchId);
        if (!$batch) {
            return back()->with('error', 'Daftar Nominatif tersimpan tidak ditemukan.');
        }

        $reportIds = array_values(array_unique(array_map('intval', $batch['report_ids'] ?? [])));
        $selectedReports = OfficerReport::with(['user', 'assignment', 'schedule.scheduleOfficers'])
            ->whereIn('id', $reportIds)
            ->orderBy('activity_date')
            ->orderBy('id')
            ->get();

        $readyReports = $selectedReports->filter(
            fn (OfficerReport $r) => $r->status === 'approved' && $r->is_nominatif_marked
        )->values();

        if ($readyReports->isEmpty()) {
            return back()->with('warning', 'Belum ada laporan pada Daftar Nominatif ini yang berstatus ACC dan masih bertanda Nominatif.');
        }

        $meta = is_array($batch['meta'] ?? null) ? $batch['meta'] : [];
        $rowOverrides = is_array($batch['rows'] ?? null) ? $batch['rows'] : [];
        $excelRows = $this->buildNominatifExcelRows($readyReports, $rowOverrides);

        ActivityLog::log(
            'export',
            'reports',
            "Mengunduh Daftar Nominatif tersimpan '" . ($meta['title_text'] ?? $batchId) . "' ({$readyReports->count()} laporan ter-ACC)."
        );

        return $this->streamNominatifWorkbook($exporter, $meta, $excelRows);
    }

    /**
     * Hapus paket Daftar Nominatif tersimpan (dan bersihkan tanda Nominatif eksklusifnya).
     */
    public function deleteSavedNominatif(string $batchId)
    {
        $deleted = OfficerReport::deleteSavedNominatifBatch($batchId, true);
        if (!$deleted) {
            return back()->with('error', 'Daftar Nominatif tersimpan tidak ditemukan.');
        }

        ActivityLog::log('delete', 'reports', "Menghapus daftar Nominatif tersimpan ({$batchId}).");

        return back()->with('success', 'Daftar Nominatif tersimpan berhasil dihapus.');
    }

    /**
     * Unduh Daftar Nominatif (.xlsx) sesuai filter aktif khusus untuk laporan yang bertanda Nominatif & sudah di-ACC.
     */
    public function downloadReadyNominatifExcel(Request $request, NominatifExcelExporter $exporter)
    {
        $readyReports = $this->buildFilteredReportQuery($request)
            ->where('status', 'approved')
            ->orderBy('activity_date')
            ->orderBy('id')
            ->get()
            ->filter(fn (OfficerReport $r) => $r->is_nominatif_marked)
            ->values();

        if ($readyReports->isEmpty()) {
            return back()->with('warning', 'Belum ada laporan yang terdaftar Nominatif dan telah di-ACC untuk diunduh.');
        }

        $readyIds = $readyReports->pluck('id')->all();
        $savedBatches = array_reverse(OfficerReport::getSavedNominatifBatches());
        $meta = [];
        $rowOverrides = [];

        foreach ($savedBatches as $batch) {
            $batchReportIds = array_map('intval', $batch['report_ids'] ?? []);
            if (empty(array_intersect($readyIds, $batchReportIds))) {
                continue;
            }
            if (!empty($batch['meta']) && is_array($batch['meta'])) {
                $meta = $batch['meta'];
            }
            if (!empty($batch['rows']) && is_array($batch['rows'])) {
                foreach ($batch['rows'] as $rid => $rowData) {
                    $rowOverrides[(int) $rid] = $rowData;
                }
            }
        }

        if (empty($meta)) {
            $meta = $this->buildDefaultNominatifMeta($readyReports);
        }

        $excelRows = $this->buildNominatifExcelRows($readyReports, $rowOverrides);

        ActivityLog::log(
            'export',
            'reports',
            "Mengunduh Daftar Nominatif ACC ({$readyReports->count()} laporan terdaftar Nominatif & ter-ACC)."
        );

        return $this->streamNominatifWorkbook($exporter, $meta, $excelRows);
    }

    /**
     * @param \Illuminate\Support\Collection<int, OfficerReport> $reports
     * @return array<string, string>
     */
    private function buildDefaultNominatifMeta($reports): array
    {
        $first = $reports->first();
        $schedule = $first?->schedule;
        $activityTitle = $schedule?->title ?: ($first?->assignment?->title ?: ($first?->activity_title ?: 'Kegiatan Lapangan'));
        $kodeMak = trim((string) ($schedule?->kode_MAK ?? ''));
        $parts = array_values(array_filter(array_map('trim', explode('.', $kodeMak)), fn ($v) => $v !== ''));
        $hasFullMak = count($parts) >= 8;

        $program = $hasFullMak ? "{$parts[0]}.{$parts[1]}.{$parts[2]}" : '054.01.GG';
        $kegiatan = $hasFullMak ? $parts[3] : '2902';
        $kro = $hasFullMak ? "{$parts[3]}.{$parts[4]}" : '2902.BMA';
        $ro = $hasFullMak ? "{$parts[3]}.{$parts[4]}.{$parts[5]}" : '2902.BMA.006';
        $komponen = $hasFullMak ? $parts[6] : '532';
        $akun = !empty($parts) ? $parts[count($parts) - 1] : '524113';

        $monthName = $schedule?->start_time
            ? Carbon::parse($schedule->start_time)->locale('id')->translatedFormat('F')
            : ($first?->activity_date ? Carbon::parse($first->activity_date)->locale('id')->translatedFormat('F') : now()->locale('id')->translatedFormat('F'));

        $stRaw = $reports->map(fn (OfficerReport $r) => $r->resolved_st_text)->first(fn ($t) => trim((string) $t) !== '') ?? '';

        return [
            'title_text' => "Daftar Penerima Perjalanan Dinas Kegiatan {$activityTitle}",
            'st_text' => $stRaw !== '' ? 'Sesuai ' . rtrim($stRaw, '.') : '',
            'program_text' => "({$program}) Program Penyediaan dan Pelayanan Informasi Statistik",
            'kegiatan_text' => "({$kegiatan}) Penyediaan dan Pengembangan Statistik Distribusi",
            'kro_text' => "({$kro}) Data dan Informasi Publik",
            'ro_text' => "({$ro}) Publikasi/Laporan Statistik",
            'komponen_text' => "({$komponen}) {$activityTitle}",
            'sub_komponen_text' => '(A) Tanpa Sub Komponen',
            'akun_text' => "({$akun}) Belanja Perjalanan Dinas Dalam Kota",
            'bulan_text' => $monthName,
            'kabupaten_text' => 'Kolaka Utara',
            'mak_code' => $akun,
            'nomor_daftar' => '',
            'signing_place_date' => 'Lasusua, ' . now()->locale('id')->translatedFormat('j F Y'),
            'treasurer_name' => 'Nasrullah, A.Md.Stat.',
            'treasurer_nip' => '199406092022031007',
            'ppk_name' => 'Hidayatullah, SE',
            'ppk_nip' => '198510292011011009',
            'maker_name' => Auth::user()?->name ?? '',
            'maker_nip' => Auth::user()?->nik ?? '',
        ];
    }

    /**
     * Batalkan / hapus tanda "Nominatif" pada laporan terpilih jika admin salah generate Daftar Nominatif.
     */
    public function unmarkNominatif(Request $request)
    {
        $validated = $request->validate([
            'report_ids' => ['required', 'array', 'min:1'],
            'report_ids.*' => ['integer', 'exists:officer_reports,id'],
        ], [
            'report_ids.required' => 'Pilih minimal satu laporan untuk membatalkan tanda Nominatif.',
            'report_ids.min' => 'Pilih minimal satu laporan untuk membatalkan tanda Nominatif.',
        ]);

        $reportIds = array_values(array_unique(array_map('intval', $validated['report_ids'])));
        $affectedCount = OfficerReport::unmarkNominatifIds($reportIds);

        ActivityLog::log(
            'update',
            'reports',
            "Membatalkan status Nominatif pada {$affectedCount} laporan perjadin."
        );

        $msg = $affectedCount > 0
            ? "Tanda Nominatif pada {$affectedCount} laporan berhasil dibatalkan. Anda dapat memilih ulang dan men-generate Daftar Nominatif kembali."
            : 'Laporan yang dipilih tidak memiliki tanda Nominatif.';

        return back()->with('success', $msg);
    }

    /**
     * Pratinjau AJAX unggahan Excel untuk memperbarui laporan yang sudah ada berdasarkan Nomor Laporan.
     */
    public function previewExcel(Request $request)
    {
        $request->validate([
            'excel_file' => ['required', 'file', 'extensions:xlsx,xls,csv,txt', 'max:10240'],
        ], [
            'excel_file.required' => 'Pilih berkas Excel (.xlsx) atau CSV terlebih dahulu.',
            'excel_file.extensions' => 'Format berkas harus berupa .xlsx, .xls, atau .csv.',
            'excel_file.max' => 'Ukuran berkas maksimal adalah 10 MB.',
        ]);

        try {
            $parsed = $this->parseAndNormalizeReportsExcel($request);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membaca berkas Excel: ' . $e->getMessage(),
            ], 422);
        }

        if (empty($parsed['rows'])) {
            return response()->json([
                'success' => false,
                'message' => 'Berkas Excel kosong atau tidak ditemukan baris dengan Nomor Laporan.',
            ], 422);
        }

        $issues = [];
        if ($parsed['unmatched_count'] > 0) {
            $issues[] = $parsed['unmatched_count'] . ' Nomor Laporan tidak ditemukan di sistem (' . implode(', ', array_slice($parsed['unmatched_numbers'], 0, 5)) . ')';
        }
        if ($parsed['missing_receipt_count'] > 0) {
            $issues[] = $parsed['missing_receipt_count'] . ' laporan dengan biaya translok > Rp 170.000 belum memiliki nota untuk di-ACC';
        }

        $message = !empty($issues)
            ? implode('; ', $issues) . '. Perbaiki sebelum menerapkan pembaruan.'
            : $parsed['matched_count'] . ' laporan siap diperbarui berdasarkan Nomor Laporan.';

        return response()->json([
            'success' => true,
            'count' => count($parsed['rows']),
            'matched_count' => $parsed['matched_count'],
            'unmatched_count' => $parsed['unmatched_count'],
            'missing_receipt_count' => $parsed['missing_receipt_count'],
            'rows' => $parsed['rows'],
            'message' => $message,
        ]);
    }

    /**
     * Terapkan pembaruan laporan dari unggahan Excel (hanya update laporan yang sudah ada berdasarkan Nomor Laporan).
     */
    public function importExcel(Request $request)
    {
        $request->validate([
            'excel_file' => ['required', 'file', 'extensions:xlsx,xls,csv,txt', 'max:10240'],
        ], [
            'excel_file.required' => 'Pilih berkas Excel (.xlsx) atau CSV terlebih dahulu.',
            'excel_file.extensions' => 'Format berkas harus berupa .xlsx, .xls, atau .csv.',
            'excel_file.max' => 'Ukuran berkas maksimal adalah 10 MB.',
        ]);

        try {
            $parsed = $this->parseAndNormalizeReportsExcel($request);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal memproses berkas Excel: ' . $e->getMessage());
        }

        if (empty($parsed['rows'])) {
            return back()->with('error', 'Berkas Excel kosong atau tidak ada baris dengan Nomor Laporan.');
        }

        if ($parsed['unmatched_count'] > 0) {
            $previewNums = implode(', ', array_slice($parsed['unmatched_numbers'], 0, 5));
            return back()->with('error', "Upload dibatalkan karena {$parsed['unmatched_count']} Nomor Laporan tidak ditemukan di sistem ({$previewNums}). Sistem hanya memperbarui laporan yang sudah terdaftar.");
        }

        if ($parsed['missing_receipt_count'] > 0) {
            return back()->with('error', "Upload dibatalkan karena {$parsed['missing_receipt_count']} laporan dengan biaya translok > Rp 170.000 belum memiliki bukti nota sehingga tidak dapat diubah ke status Disetujui.");
        }

        $updatedCount = 0;

        DB::transaction(function () use ($parsed, &$updatedCount) {
            foreach ($parsed['rows'] as $row) {
                /** @var OfficerReport|null $report */
                $report = OfficerReport::find($row['report_id']);
                if (!$report) {
                    continue;
                }

                $previousStatus = $report->status;
                $newStatus = $row['status'] ?? $previousStatus;

                $stNumber = $row['has_st_number'] ? $row['st_number'] : $report->st_number;
                $stDate = $row['has_st_date'] ? $row['st_date'] : ($report->st_date ? $report->st_date->format('Y-m-d') : null);
                $basisSt = $report->basis_st;
                if (($row['has_st_number'] || $row['has_st_date']) && !empty($stNumber)) {
                    $basisSt = OfficerReport::formatBasisSt($stNumber, $stDate);
                }

                $destVal = $row['has_activity_location'] ? $row['activity_location'] : $report->activity_location;

                $updatePayload = [
                    'officer_name' => $row['has_officer_name'] ? ($row['officer_name'] ?: $report->officer_name) : $report->officer_name,
                    'officer_nip' => $row['has_officer_nip'] ? $row['officer_nip'] : $report->officer_nip,
                    'officer_rank' => $row['has_officer_rank'] ? $row['officer_rank'] : $report->officer_rank,
                    'officer_position' => $row['has_officer_position']
                        ? (User::normalizePosition($row['officer_position'] ?: $report->officer_position, $report->user?->role) ?? $report->resolved_officer_position)
                        : $report->resolved_officer_position,
                    'activity_title' => $row['has_activity_title'] ? ($row['activity_title'] ?: $report->activity_title) : $report->activity_title,
                    'activity_date' => $row['has_activity_date'] && $row['activity_date'] ? $row['activity_date'] : $report->activity_date,
                    'origin_location' => $row['has_origin_location'] ? $row['origin_location'] : $report->origin_location,
                    'activity_location' => $destVal,
                    'destination_location' => $destVal ?: $report->destination_location,
                    'destination_purpose' => $row['has_destination_purpose'] ? $row['destination_purpose'] : $report->destination_purpose,
                    'st_number' => $stNumber,
                    'st_date' => $stDate,
                    'basis_st' => $basisSt,
                    'basis_dipa' => $row['has_basis_dipa'] ? $row['basis_dipa'] : $report->basis_dipa,
                    'work_description' => $row['has_work_description'] ? ($row['work_description'] ?: $report->work_description) : $report->work_description,
                    'obstacles' => $row['has_obstacles'] ? $row['obstacles'] : $report->obstacles,
                    'solutions' => $row['has_solutions'] ? $row['solutions'] : $report->solutions,
                    'recommendations' => $row['has_recommendations'] ? $row['recommendations'] : $report->recommendations,
                    'status' => $newStatus,
                    'admin_notes' => $row['has_admin_notes'] ? $row['admin_notes'] : $report->admin_notes,
                ];

                if (in_array($newStatus, ['approved', 'revision_needed', 'reviewing'], true)) {
                    $updatePayload['reviewed_by'] = Auth::id();
                    $updatePayload['reviewed_at'] = now();
                }

                $report->update($updatePayload);

                if ($newStatus !== $previousStatus && in_array($newStatus, ['approved', 'revision_needed'], true)) {
                    AdminNotification::markReadForReport($report->id);
                    $report->notifyOfficerDecision(Auth::id());
                }

                $updatedCount++;
            }
        });

        ActivityLog::log(
            'update',
            'reports',
            "Memperbarui {$updatedCount} laporan perjadin melalui unggahan Excel."
        );

        return back()->with('success', "Berhasil memperbarui {$updatedCount} laporan perjadin dari berkas Excel!");
    }

    private function parseAndNormalizeReportsExcel(Request $request): array
    {
        $file = $request->file('excel_file');
        $rawRows = $this->excelParser->parseGeneric($file->getRealPath(), $file->getClientOriginalExtension());

        if (empty($rawRows)) {
            return [
                'rows' => [],
                'matched_count' => 0,
                'unmatched_count' => 0,
                'unmatched_numbers' => [],
                'missing_receipt_count' => 0,
            ];
        }

        $existingReports = OfficerReport::with(['user', 'assignment'])->get();
        $reportsByNumber = [];
        foreach ($existingReports as $rep) {
            if (!empty($rep->report_number)) {
                $reportsByNumber[strtolower(trim($rep->report_number))] = $rep;
            }
            $reportsByNumber[strtolower('LAP-' . $rep->id)] = $rep;
        }

        $readCol = function (array $row, array $keywords): array {
            $normMap = [];
            foreach ($row as $k => $v) {
                $nk = strtolower(trim(preg_replace('/[^a-zA-Z0-9]/', '', (string) $k)));
                $normMap[$nk] = $v;
            }
            foreach ($keywords as $kw) {
                $ck = strtolower(trim(preg_replace('/[^a-zA-Z0-9]/', '', $kw)));
                if (array_key_exists($ck, $normMap)) {
                    $val = trim((string) $normMap[$ck]);
                    return ['found' => true, 'val' => ($val === '' || $val === '-') ? null : $val];
                }
            }
            foreach ($keywords as $kw) {
                $ck = strtolower(trim(preg_replace('/[^a-zA-Z0-9]/', '', $kw)));
                foreach ($normMap as $nk => $v) {
                    if (str_contains($nk, $ck)) {
                        $val = trim((string) $v);
                        return ['found' => true, 'val' => ($val === '' || $val === '-') ? null : $val];
                    }
                }
            }
            return ['found' => false, 'val' => null];
        };

        $parseStatus = static function (?string $raw): ?string {
            if ($raw === null) {
                return null;
            }
            $clean = strtolower(trim($raw));
            if ($clean === '' || $clean === '-') {
                return null;
            }
            if (str_contains($clean, 'setuju') || $clean === 'approved' || $clean === 'acc') {
                return 'approved';
            }
            if (str_contains($clean, 'revisi') || $clean === 'revision_needed') {
                return 'revision_needed';
            }
            if (str_contains($clean, 'periksa') || str_contains($clean, 'pemeriksaan') || $clean === 'reviewing') {
                return 'reviewing';
            }
            if (str_contains($clean, 'aju') || $clean === 'submitted') {
                return 'submitted';
            }
            if ($clean === 'draft') {
                return 'draft';
            }
            return null;
        };

        $parseDateOnly = static function (?string $val): ?string {
            if ($val === null || trim($val) === '' || trim($val) === '-') {
                return null;
            }
            $clean = trim($val);
            if (is_numeric($clean) && (float) $clean > 20000) {
                $unix = (int) round(((float) $clean - 25569) * 86400);
                return Carbon::createFromTimestampUTC($unix)->toDateString();
            }
            if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $clean, $m)) {
                return Carbon::createFromDate((int) $m[3], (int) $m[2], (int) $m[1])->toDateString();
            }
            try {
                return Carbon::parse($clean)->toDateString();
            } catch (\Throwable $e) {
                return null;
            }
        };

        $statusLabels = [
            'draft' => 'Draft',
            'submitted' => 'Diajukan',
            'reviewing' => 'Dalam Pemeriksaan',
            'revision_needed' => 'Perlu Revisi',
            'approved' => 'Disetujui',
        ];

        $normalized = [];
        $matchedCount = 0;
        $unmatchedNumbers = [];
        $missingReceiptCount = 0;

        foreach ($rawRows as $row) {
            $numCol = $readCol($row, ['nomorlaporan', 'nolaporan', 'reportnumber']);
            $reportNumber = $numCol['val'];
            if ($reportNumber === null) {
                continue;
            }

            /** @var OfficerReport|null $matchedReport */
            $matchedReport = $reportsByNumber[strtolower(trim($reportNumber))] ?? null;
            $missingReceipt = false;

            $nameCol = $readCol($row, ['namapelaksana', 'namapetugas', 'officername']);
            $nipCol = $readCol($row, ['nipnik', 'niknip', 'officernip', 'nik', 'nip']);
            $rankCol = $readCol($row, ['pangkatgolongan', 'pangkat', 'golongan', 'officerrank']);
            $posCol = $readCol($row, ['jabatan', 'posisi', 'officerposition']);
            $titleCol = $readCol($row, ['agendajadwal', 'judulkegiatan', 'activitytitle', 'agenda']);
            $actDateCol = $readCol($row, ['tanggalpelaksanaan', 'tglpelaksanaan', 'activitydate']);
            $origCol = $readCol($row, ['lokasiasal', 'originlocation']);
            $destCol = $readCol($row, ['lokasitujuan', 'activitylocation', 'destinationlocation']);
            $purposeCol = $readCol($row, ['maksudtujuanperjalanan', 'maksudtujuan', 'destinationpurpose']);
            $stNumCol = $readCol($row, ['nomorsurattugas', 'nomorst', 'nost', 'stnumber']);
            $stDateCol = $readCol($row, ['tanggalsurattugas', 'tanggalst', 'tglst', 'stdate']);
            $dipaCol = $readCol($row, ['dipasatuankerja', 'basisdipa', 'dipa']);
            $descCol = $readCol($row, ['uraianhasilkegiatan', 'uraiankegiatan', 'workdescription', 'uraian']);
            $obsCol = $readCol($row, ['kendala', 'obstacles']);
            $solCol = $readCol($row, ['solusi', 'solutions']);
            $recCol = $readCol($row, ['rekomendasi', 'saran', 'recommendations']);
            $statusCol = $readCol($row, ['statuslaporan', 'status']);
            $notesCol = $readCol($row, ['catatanadmin', 'adminnotes', 'catatan']);

            $parsedStatus = $parseStatus($statusCol['val']);
            $finalStatus = $parsedStatus ?? ($matchedReport?->status ?? 'submitted');

            if ($matchedReport) {
                $matchedCount++;
                if ($finalStatus === 'approved' && $matchedReport->hasMissingRequiredReceipt()) {
                    $missingReceipt = true;
                    $missingReceiptCount++;
                }
            } else {
                $unmatchedNumbers[] = $reportNumber;
            }

            $actDateParsed = $parseDateOnly($actDateCol['val']);
            $stDateParsed = $parseDateOnly($stDateCol['val']);

            $normalized[] = [
                'no' => count($normalized) + 1,
                'is_matched' => (bool) $matchedReport,
                'missing_receipt' => $missingReceipt,
                'report_id' => $matchedReport?->id,
                'report_number' => $reportNumber,
                'has_officer_name' => $nameCol['found'],
                'officer_name' => $nameCol['val'] ?? ($matchedReport?->resolved_officer_name ?? '-'),
                'has_officer_nip' => $nipCol['found'],
                'officer_nip' => $nipCol['val'],
                'has_officer_rank' => $rankCol['found'],
                'officer_rank' => $rankCol['val'],
                'has_officer_position' => $posCol['found'],
                'officer_position' => $posCol['val'],
                'has_activity_title' => $titleCol['found'],
                'activity_title' => $titleCol['val'] ?? ($matchedReport?->activity_title ?? '-'),
                'has_activity_date' => $actDateCol['found'],
                'activity_date' => $actDateParsed ?? ($matchedReport?->activity_date?->format('Y-m-d')),
                'has_origin_location' => $origCol['found'],
                'origin_location' => $origCol['val'],
                'has_activity_location' => $destCol['found'],
                'activity_location' => $destCol['val'],
                'has_destination_purpose' => $purposeCol['found'],
                'destination_purpose' => $purposeCol['val'],
                'has_st_number' => $stNumCol['found'],
                'st_number' => $stNumCol['val'],
                'has_st_date' => $stDateCol['found'],
                'st_date' => $stDateParsed,
                'has_basis_dipa' => $dipaCol['found'],
                'basis_dipa' => $dipaCol['val'],
                'has_work_description' => $descCol['found'],
                'work_description' => $descCol['val'] ?? ($matchedReport?->work_description ?? '-'),
                'has_obstacles' => $obsCol['found'],
                'obstacles' => $obsCol['val'],
                'has_solutions' => $solCol['found'],
                'solutions' => $solCol['val'],
                'has_recommendations' => $recCol['found'],
                'recommendations' => $recCol['val'],
                'status' => $parsedStatus,
                'status_label' => $statusLabels[$finalStatus] ?? ucfirst($finalStatus),
                'has_admin_notes' => $notesCol['found'],
                'admin_notes' => $notesCol['val'],
            ];
        }

        return [
            'rows' => $normalized,
            'matched_count' => $matchedCount,
            'unmatched_count' => count($unmatchedNumbers),
            'unmatched_numbers' => $unmatchedNumbers,
            'missing_receipt_count' => $missingReceiptCount,
        ];
    }
}

