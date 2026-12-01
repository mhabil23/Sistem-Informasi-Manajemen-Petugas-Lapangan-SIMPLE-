<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Assignment;
use App\Models\AssignmentOfficer;
use App\Models\Respondent;
use App\Models\RespondentRejection;
use App\Models\SpkrtPeriod;
use App\Services\GoogleSheetService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class RespondentController extends Controller
{
    protected GoogleSheetService $sheetService;

    public function __construct(GoogleSheetService $sheetService)
    {
        $this->sheetService = $sheetService;
    }

    public function index(Request $request)
    {
        $userId = Auth::id();

        $query = Respondent::with(['assignment', 'basts', 'latestRejection'])
            ->where('officer_id', $userId);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('family_head_name', 'like', "%{$search}%")
                  ->orWhere('informant_name', 'like', "%{$search}%")
                  ->orWhere('respondent_status', 'like', "%{$search}%")
                  ->orWhere('agency', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%");
            });
        }

        if ($assignmentId = $request->input('assignment_id')) {
            $query->where('assignment_id', $assignmentId);
        }

        if ($progressStatus = $request->input('progress_status')) {
            $query->where('progress_status', $progressStatus);
        }

        $totalMyRespondents = Respondent::where('officer_id', $userId)->count();
        $totalBelumDidata = Respondent::where('officer_id', $userId)->where('progress_status', 'belum_didata')->count();
        $totalSedangDidata = Respondent::where('officer_id', $userId)->where('progress_status', 'sedang_didata')->count();
        $totalSelesai = Respondent::where('officer_id', $userId)->where('progress_status', 'selesai')->count();
        $thisMonthCount = Respondent::where('officer_id', $userId)
            ->whereMonth('input_date', now()->month)
            ->whereYear('input_date', now()->year)
            ->count();
        $withBastCount = Respondent::where('officer_id', $userId)->has('basts')->count();

        $respondents = $query->latest('input_date')->paginate(10)->withQueryString();

        // Get activities assigned to this officer
        $myAssignmentIds = AssignmentOfficer::active()->where('user_id', $userId)->pluck('assignment_id');
        $myAssignments = Assignment::whereIn('id', $myAssignmentIds)->get();

        // Target Kuota Responden from assigned activities
        $assignedTargetSum = (int) $myAssignments->sum('target_respondents');
        $targetQuota = $assignedTargetSum > 0 ? $assignedTargetSum : 120;
        $remainingTarget = max(0, $targetQuota - $totalMyRespondents);
        $currentPeriod = SpkrtPeriod::currentPeriod();

        return view('petugas.respondents.index', compact(
            'respondents',
            'totalMyRespondents',
            'totalBelumDidata',
            'totalSedangDidata',
            'totalSelesai',
            'thisMonthCount',
            'withBastCount',
            'myAssignments',
            'targetQuota',
            'remainingTarget',
            'currentPeriod'
        ));
    }

    public function store(Request $request)
    {
        // Validasi Periode SPKRT
        $currentPeriod = SpkrtPeriod::currentPeriod();
        if (!$currentPeriod || !$currentPeriod->isOpen()) {
            $periodMsg = $currentPeriod ? $currentPeriod->status_message : 'Periode pengisian telah ditutup';
            return back()->withInput()->with('error', $periodMsg);
        }
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'family_head_name' => ['nullable', 'string', 'max:255'],
            'informant_name' => ['nullable', 'string', 'max:255'],
            'respondent_status' => ['nullable', 'string', 'max:100'],
            'address' => ['required', 'string'],
            'district' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:25'],
            'agency' => ['required', 'string', 'max:255'],
            'purpose' => ['required', 'string', 'max:500'],
            'assignment_id' => ['nullable', 'exists:assignments,id'],
            'input_date' => ['required', 'date'],
        ], [
            'address.required' => 'Alamat responden wajib diisi.',
            'agency.required' => 'Instansi / lembaga wajib diisi.',
            'purpose.required' => 'Tujuan kegiatan wajib diisi.',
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
        $validated['officer_id'] = Auth::id();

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
            "Petugas " . Auth::user()->name . " menginput data responden baru: {$respondent->name} (Pemberi Info: {$respondent->informant_name})."
        );

        return redirect()->route('petugas.respondents.index')->with('success', "Data responden '{$respondent->name}' berhasil disimpan!");
    }

    public function update(Request $request, Respondent $respondent)
    {
        if ($respondent->officer_id !== Auth::id()) {
            return back()->with('error', 'Anda tidak memiliki hak akses untuk mengubah data responden ini.');
        }

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'family_head_name' => ['nullable', 'string', 'max:255'],
            'informant_name' => ['nullable', 'string', 'max:255'],
            'respondent_status' => ['nullable', 'string', 'max:100'],
            'address' => ['required', 'string'],
            'district' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:25'],
            'agency' => ['required', 'string', 'max:255'],
            'purpose' => ['required', 'string', 'max:500'],
            'assignment_id' => ['nullable', 'exists:assignments,id'],
            'input_date' => ['required', 'date'],
            'progress_status' => ['nullable', 'string', 'in:belum_didata,sedang_didata,selesai'],
        ]);

        $headName = trim($request->input('family_head_name') ?: $request->input('name', ''));
        if (empty($headName)) {
            return back()->withErrors(['name' => 'Nama Kepala Keluarga (KRT) wajib diisi.'])->withInput();
        }

        $validated['name'] = $headName;
        $validated['family_head_name'] = $headName;
        $validated['informant_name'] = trim($request->input('informant_name') ?: $headName);
        $validated['respondent_status'] = trim($request->input('respondent_status') ?: 'Kepala Keluarga (KRT)');
        if ($request->filled('progress_status')) {
            $validated['progress_status'] = $request->input('progress_status');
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
                'input_date' => $respondent->input_date->toDateString(),
                'updated_at' => now()->toISOString(),
            ]);
        }

        ActivityLog::log(
            'update',
            'respondents',
            "Petugas " . Auth::user()->name . " memperbarui data responden: {$respondent->name}."
        );

        return back()->with('success', "Data responden '{$respondent->name}' berhasil diperbarui!");
    }

    /**
     * Petugas Lapangan mengajukan Surat Pernyataan Penolakan Responden (Alur B).
     */
    public function submitRejection(Request $request, Respondent $respondent)
    {
        if ($respondent->officer_id !== Auth::id()) {
            return back()->with('error', 'Anda tidak memiliki hak untuk mengajukan penolakan responden ini.');
        }

        $validated = $request->validate([
            'rejection_date' => ['required', 'date'],
            'reason' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'signer_type' => ['required', 'in:respondent,witness'],
            'witness_name' => ['nullable', 'required_if:signer_type,witness', 'string', 'max:255'],
            'witness_position' => ['nullable', 'string', 'max:255'],
            'signature_data' => ['nullable', 'string'],
            'officer_signature_data' => ['nullable', 'string'],
        ], [
            'rejection_date.required' => 'Tanggal penolakan wajib diisi.',
            'reason.required' => 'Alasan penolakan wajib dipilih.',
            'witness_name.required_if' => 'Nama aparat/saksi wajib diisi jika responden menolak bertandatangan.',
        ]);

        // Simpan Tanda Tangan Canvas Responden / Saksi
        $signaturePath = null;
        if (!empty($request->input('signature_data')) && str_starts_with($request->input('signature_data'), 'data:image')) {
            $data = $request->input('signature_data');
            $data = substr($data, strpos($data, ',') + 1);
            $data = base64_decode($data);
            $fileName = 'signatures/rejections/' . uniqid('sign_resp_rej_') . '.png';
            Storage::disk('public')->put($fileName, $data);
            $signaturePath = $fileName;
        }

        // Simpan Tanda Tangan Petugas jika ada
        $officerSignaturePath = null;
        if (!empty($request->input('officer_signature_data')) && str_starts_with($request->input('officer_signature_data'), 'data:image')) {
            $data = $request->input('officer_signature_data');
            $data = substr($data, strpos($data, ',') + 1);
            $data = base64_decode($data);
            $fileName = 'signatures/rejections/' . uniqid('sign_off_rej_') . '.png';
            Storage::disk('public')->put($fileName, $data);
            $officerSignaturePath = $fileName;
        }

        $rejectionNumber = RespondentRejection::generateRejectionNumber();

        $rejection = RespondentRejection::create([
            'rejection_number' => $rejectionNumber,
            'respondent_id' => $respondent->id,
            'assignment_id' => $respondent->assignment_id,
            'officer_id' => Auth::id(),
            'rejection_date' => $validated['rejection_date'],
            'reason' => $validated['reason'],
            'notes' => $validated['notes'] ?? null,
            'signer_type' => $validated['signer_type'],
            'witness_name' => $validated['witness_name'] ?? null,
            'witness_position' => $validated['witness_position'] ?? null,
            'signature_path' => $signaturePath,
            'officer_signature_path' => $officerSignaturePath,
            'status' => RespondentRejection::STATUS_PENDING,
        ]);

        // Perbarui progress_status responden menjadi sedang_didata (penolakan diajukan)
        $respondent->update([
            'progress_status' => 'sedang_didata',
        ]);

        ActivityLog::log(
            'create',
            'respondents',
            "Petugas " . Auth::user()->name . " mengajukan Surat Pernyataan Penolakan {$rejection->rejection_number} untuk responden {$respondent->name} (Menunggu ACC Admin)."
        );

        return redirect()->route('petugas.respondents.index')
            ->with('success', "Surat Pernyataan Penolakan '{$rejection->rejection_number}' berhasil diajukan dengan Tanda Tangan Digital! Berkas dikirimkan ke Admin untuk diverifikasi & di-ACC.");
    }

    public function downloadRejectionPdf(RespondentRejection $rejection)
    {
        if ($rejection->officer_id !== Auth::id() && !Auth::user()->isAdmin()) {
            abort(403);
        }

        $rejection->load(['respondent', 'officer', 'assignment', 'approver']);
        $pdf = Pdf::loadView('pdf.respondent_rejection', compact('rejection'))->setPaper('a4', 'portrait');

        return $pdf->download('Pernyataan-Penolakan-' . str_replace(['/', '\\'], '-', $rejection->rejection_number) . '.pdf');
    }

    public function previewRejectionPdf(RespondentRejection $rejection)
    {
        if ($rejection->officer_id !== Auth::id() && !Auth::user()->isAdmin()) {
            abort(403);
        }

        $rejection->load(['respondent', 'officer', 'assignment', 'approver']);
        $pdf = Pdf::loadView('pdf.respondent_rejection', compact('rejection'))->setPaper('a4', 'portrait');

        return $pdf->stream('Pernyataan-Penolakan-' . str_replace(['/', '\\'], '-', $rejection->rejection_number) . '.pdf');
    }
}

