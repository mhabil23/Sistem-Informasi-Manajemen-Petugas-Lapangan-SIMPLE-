<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Assignment;
use App\Models\Respondent;
use App\Models\RespondentRejection;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RespondentRejectionController extends Controller
{
    /**
     * Tampilkan Halaman Verifikasi & ACC Surat Pernyataan Penolakan Responden.
     */
    public function index(Request $request)
    {
        $status = $request->input('status');
        $search = $request->input('search');
        $assignmentId = $request->input('assignment_id');
        $officerId = $request->input('officer_id');

        $query = RespondentRejection::with(['respondent', 'officer', 'assignment', 'approver'])
            ->latest('rejection_date');

        if ($status && in_array($status, ['pending', 'approved', 'rejected'])) {
            $query->where('status', $status);
        }

        if ($assignmentId) {
            $query->where('assignment_id', $assignmentId);
        }

        if ($officerId) {
            $query->where('officer_id', $officerId);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('rejection_number', 'like', "%{$search}%")
                  ->orWhere('reason', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%")
                  ->orWhereHas('respondent', fn($rq) => $rq->where('name', 'like', "%{$search}%")->orWhere('family_head_name', 'like', "%{$search}%"))
                  ->orWhereHas('officer', fn($oq) => $oq->where('name', 'like', "%{$search}%"));
            });
        }

        $totalCount = RespondentRejection::count();
        $pendingCount = RespondentRejection::where('status', 'pending')->count();
        $approvedCount = RespondentRejection::where('status', 'approved')->count();
        $rejectedCount = RespondentRejection::where('status', 'rejected')->count();

        $rejections = $query->paginate(10)->withQueryString();

        $assignments = Assignment::orderBy('title')->get();
        $officers = User::fieldStaff()->where('status', 'active')->orderBy('name')->get();

        return view('admin.respondents.rejections', compact(
            'rejections',
            'status',
            'search',
            'totalCount',
            'pendingCount',
            'approvedCount',
            'rejectedCount',
            'assignments',
            'officers'
        ));
    }

    /**
     * Admin Menyetujui (ACC) Pengajuan Penolakan Responden (Alur B).
     * Efek otomatis: Sampel responden lama OTOMATIS menjadi Nonaktif (is_active = false).
     */
    public function approve(Request $request, RespondentRejection $rejection)
    {
        $validated = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $respondent = $rejection->respondent;

        $rejection->update([
            'status' => RespondentRejection::STATUS_APPROVED,
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'admin_notes' => $validated['admin_notes'] ?? null,
        ]);

        // Otomatis menonaktifkan sampel responden lama
        if ($respondent) {
            $respondent->update([
                'is_active' => false,
                'inactive_reason' => $rejection->reason,
                'inactive_notes' => "Penolakan disetujui Admin pada " . now()->format('d/m/Y H:i') . " (Surat: {$rejection->rejection_number}). " . ($rejection->notes ?? ''),
                'progress_status' => 'belum_didata', // Selesai proses penolakan, sampel lama nonaktif
            ]);
        }

        ActivityLog::log(
            'update',
            'respondents',
            "Administrator " . Auth::user()->name . " meng-ACC Surat Pernyataan Penolakan {$rejection->rejection_number} untuk responden {$respondent->name}. Sampel lama otomatis NONAKTIF."
        );

        return back()->with('success', "Penolakan responden '{$respondent->name}' berhasil di-ACC! Sampel lama kini berstatus NONAKTIF dan siap dibuatkan sampel pengganti.");
    }

    /**
     * Admin Menolak Pengajuan Penolakan (Minta Kunjungan Ulang).
     */
    public function rejectProposal(Request $request, RespondentRejection $rejection)
    {
        $validated = $request->validate([
            'admin_notes' => ['required', 'string', 'max:1000'],
        ], [
            'admin_notes.required' => 'Alasan penolakan / instruksi kunjungan ulang wajib diisi.',
        ]);

        $respondent = $rejection->respondent;

        $rejection->update([
            'status' => RespondentRejection::STATUS_REJECTED,
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'admin_notes' => $validated['admin_notes'],
        ]);

        if ($respondent) {
            $respondent->update([
                'progress_status' => 'belum_didata',
            ]);
        }

        ActivityLog::log(
            'update',
            'respondents',
            "Administrator " . Auth::user()->name . " menolak permohonan penolakan {$rejection->rejection_number} untuk responden {$respondent->name}. Petugas diminta kunjungan ulang."
        );

        return back()->with('success', "Permohonan penolakan ditolak. Petugas lapangan diinstruksikan untuk melakukan kunjungan ulang.");
    }

    /**
     * Admin membuat Sampel Responden Pengganti untuk responden yang menolak.
     */
    public function createReplacement(Request $request, RespondentRejection $rejection)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'family_head_name' => ['nullable', 'string', 'max:255'],
            'informant_name' => ['nullable', 'string', 'max:255'],
            'respondent_status' => ['nullable', 'string', 'max:100'],
            'address' => ['required', 'string'],
            'district' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:25'],
            'agency' => ['nullable', 'string', 'max:255'],
            'purpose' => ['nullable', 'string', 'max:500'],
            'input_date' => ['required', 'date'],
        ], [
            'name.required' => 'Nama Kepala Keluarga (KRT) pengganti wajib diisi.',
            'address.required' => 'Alamat responden pengganti wajib diisi.',
        ]);

        $oldRespondent = $rejection->respondent;
        $headName = trim($validated['name']);

        $replacement = Respondent::create([
            'name' => $headName,
            'family_head_name' => $headName,
            'informant_name' => trim($validated['informant_name'] ?? $headName),
            'respondent_status' => trim($validated['respondent_status'] ?? 'Kepala Keluarga (KRT)'),
            'address' => $validated['address'],
            'district' => $validated['district'] ?? ($oldRespondent->district ?? null),
            'phone' => $validated['phone'] ?? null,
            'agency' => $validated['agency'] ?? ($oldRespondent->agency ?? 'Rumah Tangga'),
            'purpose' => $validated['purpose'] ?? ($oldRespondent->purpose ?? 'Pendataan Lapangan'),
            'assignment_id' => $oldRespondent->assignment_id,
            'officer_id' => $oldRespondent->officer_id,
            'input_date' => $validated['input_date'],
            'is_active' => true,
            'replacement_for_id' => $oldRespondent->id,
            'progress_status' => 'belum_didata',
        ]);

        $rejection->update([
            'replacement_respondent_id' => $replacement->id,
        ]);

        ActivityLog::log(
            'create',
            'respondents',
            "Menambahkan sampel responden pengganti: {$replacement->name} menggantikan {$oldRespondent->name}."
        );

        return back()->with('success', "Sampel pengganti '{$replacement->name}' berhasil ditambahkan untuk Petugas {$rejection->officer->name}!");
    }

    public function downloadPdf(RespondentRejection $rejection)
    {
        $rejection->load(['respondent', 'officer', 'assignment', 'approver']);
        $pdf = Pdf::loadView('pdf.respondent_rejection', compact('rejection'))->setPaper('a4', 'portrait');

        return $pdf->download('Pernyataan-Penolakan-' . str_replace(['/', '\\'], '-', $rejection->rejection_number) . '.pdf');
    }

    public function previewPdf(RespondentRejection $rejection)
    {
        $rejection->load(['respondent', 'officer', 'assignment', 'approver']);
        $pdf = Pdf::loadView('pdf.respondent_rejection', compact('rejection'))->setPaper('a4', 'portrait');

        return $pdf->stream('Pernyataan-Penolakan-' . str_replace(['/', '\\'], '-', $rejection->rejection_number) . '.pdf');
    }
}
