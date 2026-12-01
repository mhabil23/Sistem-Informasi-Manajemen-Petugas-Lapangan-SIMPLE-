@extends('layouts.app')

@section('title', 'Verifikasi Surat Penolakan Responden - SIMPEL')
@section('page_title', 'Verifikasi & ACC Penolakan Responden')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="text-decoration-none">Admin</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.respondents.index') }}" class="text-decoration-none">Data Responden</a></li>
    <li class="breadcrumb-item active" aria-current="page">Penolakan Responden (Alur B)</li>
@endsection

@push('styles')
<style>
.bento-card-clean {
    background: #FFFFFF;
    border-radius: 20px;
    border: 1px solid #E2E8F0;
    box-shadow: 0 4px 16px rgba(15, 23, 42, 0.03);
}
.bento-stat-card {
    background: #FFFFFF;
    border-radius: 18px;
    border: 1px solid #E2E8F0;
    padding: 1.15rem 1.25rem;
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.02);
    display: flex;
    align-items: center;
    gap: 1rem;
    height: 100%;
}
.bento-stat-icon {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.3rem;
    flex-shrink: 0;
}
.bento-table-card {
    background: #FFFFFF;
    border-radius: 20px;
    border: 1px solid #E2E8F0;
    box-shadow: 0 4px 18px rgba(15, 23, 42, 0.03);
    overflow: hidden;
}
.bento-table-header {
    padding: 0.9rem 1.25rem;
    border-bottom: 1px solid #E2E8F0;
    background: #FAFAFA;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.75rem;
}
.bento-table-fixed {
    table-layout: fixed;
    width: 100%;
    margin-bottom: 0;
    font-size: 0.8rem;
}
.bento-table-fixed th {
    background: #F8FAFC;
    color: #475569;
    font-weight: 700;
    font-size: 0.68rem;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    padding: 0.75rem 0.6rem;
    border-bottom: 1px solid #E2E8F0;
    white-space: nowrap;
}
.bento-table-fixed td {
    padding: 0.75rem 0.6rem;
    vertical-align: middle;
    border-bottom: 1px solid #F1F5F9;
}
.bento-table-fixed tbody tr:hover {
    background-color: #F8FAFC;
}
.btn-bps-orange {
    background: #F37021;
    color: #FFFFFF !important;
    border: none;
    font-weight: 700;
    border-radius: 999px;
    padding: 0.45rem 1rem;
    box-shadow: 0 4px 12px rgba(243, 112, 33, 0.25);
    transition: all 0.2s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    font-size: 0.8rem;
}
.btn-bps-orange:hover {
    background: #E05D0E;
    transform: translateY(-1px);
}
.bento-action-btn {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.8rem;
    padding: 0;
    border: 1px solid #CBD5E1;
    background: #FFFFFF;
    color: #475569;
    text-decoration: none;
    transition: all 0.15s ease;
}
.bento-action-btn:hover {
    transform: translateY(-1px);
}
</style>
@endpush

@section('content')
<!-- KPI Stat Cards -->
<div class="row g-3 mb-3">
    <div class="col-xl-3 col-sm-6">
        <div class="bento-stat-card">
            <div class="bento-stat-icon" style="background: #F1F5F9; color: #475569;">
                <i class="bi bi-file-earmark-text-fill"></i>
            </div>
            <div>
                <span class="text-muted small fw-semibold" style="font-size: 0.72rem;">TOTAL PENOLAKAN</span>
                <h4 class="fw-bold mb-0 text-dark">{{ $totalCount }}</h4>
                <span class="text-muted small" style="font-size: 0.68rem;">Surat pernyataan tercatat</span>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="bento-stat-card border-warning-subtle">
            <div class="bento-stat-icon" style="background: #FFFBEB; color: #D97706;">
                <i class="bi bi-hourglass-split"></i>
            </div>
            <div>
                <span class="text-muted small fw-semibold" style="font-size: 0.72rem;">MENUNGGU ACC ADMIN</span>
                <h4 class="fw-bold mb-0 text-warning">{{ $pendingCount }}</h4>
                <span class="text-muted small" style="font-size: 0.68rem;">Perlu diverifikasi &amp; di-ACC</span>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="bento-stat-card border-success-subtle">
            <div class="bento-stat-icon" style="background: #F0FDF4; color: #16A34A;">
                <i class="bi bi-check-circle-fill"></i>
            </div>
            <div>
                <span class="text-muted small fw-semibold" style="font-size: 0.72rem;">DISETUJUI / NONAKTIF</span>
                <h4 class="fw-bold mb-0 text-success">{{ $approvedCount }}</h4>
                <span class="text-muted small" style="font-size: 0.68rem;">Sampel lama nonaktif resmi</span>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="bento-stat-card border-danger-subtle">
            <div class="bento-stat-icon" style="background: #FEF2F2; color: #DC2626;">
                <i class="bi bi-x-circle-fill"></i>
            </div>
            <div>
                <span class="text-muted small fw-semibold" style="font-size: 0.72rem;">DITOLAK ADMIN</span>
                <h4 class="fw-bold mb-0 text-danger">{{ $rejectedCount }}</h4>
                <span class="text-muted small" style="font-size: 0.68rem;">Minta kunjungan ulang</span>
            </div>
        </div>
    </div>
</div>

<!-- Filter Bar -->
<div class="bento-card-clean p-3 mb-3">
    <form method="GET" action="{{ route('admin.respondents.rejections.index') }}" class="row g-2 align-items-center">
        <!-- Filter Status ACC -->
        <div class="col-xl-3 col-md-4">
            <select name="status" class="form-select form-select-sm">
                <option value="">-- Semua Status ACC --</option>
                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>⏳ Menunggu Verifikasi Admin (Pending)</option>
                <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>✅ Disetujui Admin (Sampel Nonaktif)</option>
                <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>❌ Ditolak Admin (Kunjungan Ulang)</option>
            </select>
        </div>

        <!-- Filter Kegiatan -->
        <div class="col-xl-3 col-md-4">
            <select name="assignment_id" class="form-select form-select-sm">
                <option value="">-- Pilih Kegiatan Sensus --</option>
                @foreach($assignments as $asgn)
                    <option value="{{ $asgn->id }}" {{ request('assignment_id') == $asgn->id ? 'selected' : '' }}>{{ $asgn->title }}</option>
                @endforeach
            </select>
        </div>

        <!-- Filter Petugas -->
        <div class="col-xl-3 col-md-4">
            <select name="officer_id" class="form-select form-select-sm">
                <option value="">-- Pilih Petugas Pelapor --</option>
                @foreach($officers as $off)
                    <option value="{{ $off->id }}" {{ request('officer_id') == $off->id ? 'selected' : '' }}>{{ $off->name }}</option>
                @endforeach
            </select>
        </div>

        <!-- Search & Submit -->
        <div class="col-xl-3 col-md-12">
            <div class="input-group input-group-sm">
                <input type="text" name="search" class="form-control" placeholder="Cari surat, responden, kronologi..." value="{{ request('search') }}">
                <button type="submit" class="btn text-white fw-bold px-3" style="background: var(--bps-orange, #F37021);" title="Terapkan Pencarian">
                    <i class="bi bi-search"></i>
                </button>
                @if(request()->hasAny(['status', 'assignment_id', 'officer_id', 'search']))
                    <a href="{{ route('admin.respondents.rejections.index') }}" class="btn btn-outline-secondary" title="Reset Filter">
                        <i class="bi bi-arrow-clockwise"></i>
                    </a>
                @endif
            </div>
        </div>
    </form>
</div>

<!-- Table Card -->
<div class="bento-table-card mb-4">
    <div class="bento-table-header">
        <div>
            <h6 class="fw-bold text-dark mb-0" style="font-size: 0.92rem;">
                Daftar Surat Pernyataan Penolakan Responden
            </h6>
            <span class="text-muted" style="font-size: 0.7rem;">
                Pengajuan resmi penolakan lapangan (Alur B) dengan bukti Tanda Tangan Digital &amp; PDF Resmi
            </span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('admin.respondents.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1" style="font-size: 0.78rem;">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Data Responden
            </a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table bento-table-fixed align-middle mb-0">
            <thead>
                <tr>
                    <th style="width: 14%;">No. Surat &amp; Tanggal</th>
                    <th style="width: 16%;">Petugas Lapangan (PCL)</th>
                    <th style="width: 20%;">Responden yang Menolak</th>
                    <th style="width: 14%;">Alasan Penolakan</th>
                    <th style="width: 12%; text-align: center;">Tanda Tangan</th>
                    <th style="width: 12%; text-align: center;">Status ACC</th>
                    <th style="width: 12%; text-align: right;" class="pe-3">Aksi Admin</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rejections as $rej)
                    <tr>
                        <!-- No Surat & Tanggal -->
                        <td>
                            <div class="fw-bold text-dark text-truncate" style="font-size: 0.78rem;" title="{{ $rej->rejection_number }}">
                                {{ $rej->rejection_number }}
                            </div>
                            <div class="text-muted small" style="font-size: 0.68rem;">
                                <i class="bi bi-calendar-event me-0.5"></i> {{ $rej->rejection_date->format('d/m/Y') }}
                            </div>
                            @if($rej->assignment)
                                <span class="badge bg-light text-secondary border text-truncate mt-0.5" style="max-width: 130px; font-size: 0.62rem;" title="{{ $rej->assignment->title }}">
                                    {{ $rej->assignment->title }}
                                </span>
                            @endif
                        </td>

                        <!-- Petugas -->
                        <td>
                            <div class="d-flex align-items-center gap-1.5">
                                <div class="rounded-circle bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center flex-shrink-0" style="width: 26px; height: 26px; font-size: 0.7rem;">
                                    {{ strtoupper(substr($rej->officer ? $rej->officer->name : 'P', 0, 1)) }}
                                </div>
                                <div class="overflow-hidden">
                                    <div class="fw-bold text-dark text-truncate" style="font-size: 0.78rem;" title="{{ $rej->officer ? $rej->officer->name : '-' }}">
                                        {{ $rej->officer ? $rej->officer->name : '-' }}
                                    </div>
                                    <div class="text-muted text-truncate" style="font-size: 0.66rem;">
                                        ID: {{ $rej->officer->nip_nik ?? '-' }}
                                    </div>
                                </div>
                            </div>
                        </td>

                        <!-- Responden -->
                        <td>
                            <div class="fw-bold text-dark text-truncate" style="font-size: 0.8rem;" title="{{ $rej->respondent ? ($rej->respondent->family_head_name ?? $rej->respondent->name) : '-' }}">
                                {{ $rej->respondent ? ($rej->respondent->family_head_name ?? $rej->respondent->name) : '-' }}
                            </div>
                            <div class="text-muted small text-truncate" style="font-size: 0.7rem;" title="{{ $rej->respondent ? $rej->respondent->address : '-' }}">
                                <i class="bi bi-geo-alt-fill text-danger me-0.5"></i> {{ $rej->respondent ? $rej->respondent->address : '-' }}
                            </div>
                            @if($rej->respondent && $rej->respondent->district)
                                <span class="badge bg-light text-secondary border" style="font-size: 0.62rem;">
                                    {{ $rej->respondent->district }}
                                </span>
                            @endif
                        </td>

                        <!-- Alasan & Kronologi -->
                        <td>
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle text-truncate d-inline-block" style="max-width: 100%; font-size: 0.68rem;" title="{{ $rej->reason }}">
                                {{ $rej->reason }}
                            </span>
                            @if($rej->notes)
                                <div class="text-muted small text-truncate mt-0.5" style="font-size: 0.68rem;" title="{{ $rej->notes }}">
                                    "{{ $rej->notes }}"
                                </div>
                            @endif
                        </td>

                        <!-- Tanda Tangan & Bukti PDF -->
                        <td class="text-center">
                            @if($rej->signer_type === 'witness')
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-2 py-0.5 text-nowrap" style="font-size: 0.62rem;" title="Disaksikan Saksi: {{ $rej->witness_name }}">
                                    <i class="bi bi-people-fill me-0.5"></i> Saksi RT/Kadus
                                </span>
                            @else
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-0.5 text-nowrap" style="font-size: 0.62rem;">
                                    <i class="bi bi-pen-fill me-0.5"></i> TTD Responden
                                </span>
                            @endif
                            <div class="mt-1">
                                <a href="{{ route('admin.respondents.rejections.preview', $rej) }}" target="_blank" class="badge bg-light text-primary border text-decoration-none" style="font-size: 0.65rem;">
                                    <i class="bi bi-file-earmark-pdf me-0.5"></i> Buka PDF
                                </a>
                            </div>
                        </td>

                        <!-- Status ACC -->
                        <td class="text-center">
                            {!! $rej->status_badge !!}
                            @if($rej->status === 'approved' && $rej->replacement_respondent_id)
                                <div class="mt-0.5">
                                    <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-2 py-0.2" style="font-size: 0.6rem;" title="Sampel pengganti telah ditambahkan">
                                        <i class="bi bi-arrow-left-right me-0.5"></i> Pengganti Ada
                                    </span>
                                </div>
                            @endif
                        </td>

                        <!-- Aksi Admin -->
                        <td class="text-end pe-3">
                            <div class="d-inline-flex gap-1 align-items-center justify-content-end">
                                <!-- Preview PDF -->
                                <a href="{{ route('admin.respondents.rejections.preview', $rej) }}" 
                                   target="_blank" 
                                   class="bento-action-btn text-primary border-primary-subtle" 
                                   title="Lihat PDF Surat Pernyataan" 
                                   data-bs-toggle="tooltip">
                                    <i class="bi bi-eye"></i>
                                </a>

                                <!-- Unduh PDF -->
                                <a href="{{ route('admin.respondents.rejections.download', $rej) }}" 
                                   class="bento-action-btn text-success border-success-subtle" 
                                   title="Unduh PDF Resmi" 
                                   data-bs-toggle="tooltip">
                                    <i class="bi bi-download"></i>
                                </a>

                                @if($rej->status === 'pending')
                                    <!-- Tombol ACC / Setujui Penolakan -->
                                    <button type="button" 
                                            class="bento-action-btn text-success border-success bg-success-subtle" 
                                            title="ACC &amp; Nonaktifkan Sampel Responden Ini" 
                                            data-bs-toggle="tooltip"
                                            onclick="openApproveModal({{ json_encode($rej) }})">
                                        <i class="bi bi-check-lg"></i>
                                    </button>

                                    <!-- Tombol Tolak Pengajuan -->
                                    <button type="button" 
                                            class="bento-action-btn text-danger border-danger-subtle bg-danger-subtle" 
                                            title="Tolak Permohonan (Minta Kunjungan Ulang)" 
                                            data-bs-toggle="tooltip"
                                            onclick="openRejectProposalModal({{ json_encode($rej) }})">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                @elseif($rej->status === 'approved')
                                    @if(!$rej->replacement_respondent_id)
                                        <!-- Tombol Cepat Tambah Sampel Pengganti -->
                                        <button type="button" 
                                                class="bento-action-btn text-primary border-primary bg-primary-subtle" 
                                                title="Tambah Sampel Pengganti Baru" 
                                                data-bs-toggle="tooltip"
                                                onclick="openReplacementModal({{ json_encode($rej) }})">
                                            <i class="bi bi-person-plus-fill"></i>
                                        </button>
                                    @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-folder-x display-6 text-secondary opacity-50 mb-2 d-block"></i>
                            <div class="fw-semibold">Tidak ada surat pernyataan penolakan responden ditemukan.</div>
                            <span class="small text-muted">Surat penolakan yang diajukan oleh petugas lapangan akan muncul di sini untuk di-ACC Admin.</span>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($rejections->hasPages())
        <div class="p-3 bg-white border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="small text-muted" style="font-size: 0.75rem;">
                Menampilkan {{ $rejections->firstItem() }} sampai {{ $rejections->lastItem() }} dari {{ $rejections->total() }} surat
            </div>
            <div>
                {{ $rejections->links('pagination::bootstrap-5') }}
            </div>
        </div>
    @endif
</div>

<!-- ==============================================================
     MODAL ACC / SETUJUI PENOLAKAN
     ============================================================== -->
<div class="modal fade" id="approveModal" tabindex="-1" aria-labelledby="approveModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius: 20px; overflow: hidden;">
            <div class="modal-header border-bottom py-3 px-4 bg-light">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-3 p-1.5 text-white d-flex align-items-center justify-content-center bg-success" style="width: 32px; height: 32px;">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                    <div>
                        <h6 class="modal-title fw-bold text-dark mb-0" id="approveModalLabel">ACC Penolakan Responden</h6>
                        <span class="text-muted" style="font-size: 0.72rem;">Setujui permohonan &amp; nonaktifkan sampel lama</span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="approveForm" method="POST">
                @csrf
                @method('PATCH')
                <div class="modal-body p-4">
                    <div class="alert alert-success border-0 rounded-3 p-3 mb-3" style="font-size: 0.78rem;">
                        <i class="bi bi-info-circle-fill me-1"></i> Dengan menyetujui (ACC) dokumen ini:
                        <ul class="mb-0 ps-3 mt-1 text-secondary">
                            <li>Responden <strong id="acc_resp_name" class="text-dark"></strong> akan <strong>OTOMATIS BERUBAH MENJADI NONAKTIF</strong> dalam database responden.</li>
                            <li>Data lama tetap tersimpan utuh dan tidak terhapus untuk bukti audit BPS.</li>
                            <li>Admin dapat segera menambahkan 1 sampel pengganti aktif untuk petugas terkait.</li>
                        </ul>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary mb-1">CATATAN VERIFIKASI ADMIN (OPSIONAL)</label>
                        <textarea name="admin_notes" class="form-control" rows="2" placeholder="Contoh: Dokumen penolakan diverifikasi sah sesuai kunjungan lapangan tanggal 2 Januari..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top py-2.5 px-4 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3 py-1.5" data-bs-dismiss="modal" style="font-size: 0.82rem;">Batal</button>
                    <button type="submit" class="btn btn-success rounded-pill px-3.5 py-1.5 fw-bold" style="font-size: 0.82rem;">
                        <i class="bi bi-check2-circle me-1"></i> Setujui &amp; Nonaktifkan Sampel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==============================================================
     MODAL TOLAK PENGAJUAN (MINTA KUNJUNGAN ULANG)
     ============================================================== -->
<div class="modal fade" id="rejectProposalModal" tabindex="-1" aria-labelledby="rejectProposalModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius: 20px; overflow: hidden;">
            <div class="modal-header border-bottom py-3 px-4 bg-light">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-3 p-1.5 text-white d-flex align-items-center justify-content-center bg-danger" style="width: 32px; height: 32px;">
                        <i class="bi bi-x-circle-fill"></i>
                    </div>
                    <div>
                        <h6 class="modal-title fw-bold text-dark mb-0" id="rejectProposalModalLabel">Tolak Permohonan Penolakan</h6>
                        <span class="text-muted" style="font-size: 0.72rem;">Instruksikan petugas untuk melakukan kunjungan ulang</span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="rejectProposalForm" method="POST">
                @csrf
                @method('PATCH')
                <div class="modal-body p-4">
                    <p class="small text-secondary mb-3">
                        Jika bukti penolakan belum cukup kuat atau responden masih berpotensi dibujuk dengan bantuan Pengawas (PML) atau Aparat Desa, Admin dapat menolak permohonan ini.
                    </p>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary mb-1">
                            ALASAN PENOLAKAN / INSTRUKSI KUNJUNGAN ULANG <span class="text-danger">*</span>
                        </label>
                        <textarea name="admin_notes" class="form-control" rows="3" placeholder="Contoh: Mohon lakukan pendekatan ulang bersama Ketua RT pada hari libur/malam hari..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top py-2.5 px-4 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3 py-1.5" data-bs-dismiss="modal" style="font-size: 0.82rem;">Batal</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-3.5 py-1.5 fw-bold" style="font-size: 0.82rem;">
                        <i class="bi bi-arrow-repeat me-1"></i> Tolak &amp; Minta Kunjungan Ulang
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==============================================================
     MODAL TAMBAH SAMPEL PENGGANTI (ALUR B)
     ============================================================== -->
<div class="modal fade" id="replacementModal" tabindex="-1" aria-labelledby="replacementModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow" style="border-radius: 20px; overflow: hidden;">
            <div class="modal-header border-bottom py-3 px-4 bg-light">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-3 p-1.5 text-white d-flex align-items-center justify-content-center bg-primary" style="width: 32px; height: 32px;">
                        <i class="bi bi-person-plus-fill"></i>
                    </div>
                    <div>
                        <h6 class="modal-title fw-bold text-dark mb-0" id="replacementModalLabel">Tambah Sampel Responden Pengganti</h6>
                        <span class="text-muted" style="font-size: 0.72rem;">Gantikan responden yang menolak dengan responden baru yang aktif</span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="replacementForm" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="alert alert-primary border-0 rounded-3 p-3 mb-3" style="font-size: 0.78rem;">
                        <i class="bi bi-arrow-left-right text-primary me-1"></i> Menggantikan Responden: <strong id="rep_old_name">-</strong><br>
                        Sampel pengganti ini akan dialokasikan langsung ke Petugas: <strong id="rep_officer_name">-</strong>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label class="form-label small fw-bold text-secondary mb-1">
                                NAMA KEPALA KELUARGA (KRT) PENGGANTI <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="name" class="form-control" placeholder="Contoh: Muhammad Ihsan" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-bold text-secondary mb-1">NOMOR HP / WHATSAPP</label>
                            <input type="text" name="phone" class="form-control" placeholder="Contoh: 08123456789">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label class="form-label small fw-bold text-secondary mb-1">NAMA PEMBERI INFORMASI (OPSIONAL)</label>
                            <input type="text" name="informant_name" class="form-control" placeholder="Sama dengan KRT jika belum diketahui">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-bold text-secondary mb-1">STATUS RESPONDEN / HUBUNGAN</label>
                            <select name="respondent_status" class="form-select">
                                <option value="Kepala Keluarga (KRT)">Kepala Keluarga (KRT)</option>
                                <option value="Istri / Suami (Pasangan)">Istri / Suami (Pasangan)</option>
                                <option value="Anak Kandung">Anak Kandung</option>
                                <option value="Famili Lain / ART">Famili Lain / ART</option>
                                <option value="Lainnya">Lainnya</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label class="form-label small fw-bold text-secondary mb-1">
                                ALAMAT LENGKAP PENGGANTI <span class="text-danger">*</span>
                            </label>
                            <textarea name="address" class="form-control" rows="2" placeholder="Nama jalan, RT/RW, Dusun..." required></textarea>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-bold text-secondary mb-1">KECAMATAN / WILAYAH</label>
                            <select name="district" id="rep_district" class="form-select">
                                <option value="">-- Pilih Kecamatan --</option>
                                @foreach(\App\Models\Respondent::DISTRICTS as $dist)
                                    <option value="{{ $dist }}">{{ $dist }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary mb-1">INSTANSI / ASAL LEMBAGA</label>
                            <input type="text" name="agency" class="form-control" value="Rumah Tangga">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary mb-1">TANGGAL INPUT <span class="text-danger">*</span></label>
                            <input type="date" name="input_date" class="form-control" value="{{ now()->toDateString() }}" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top py-2.5 px-4 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3 py-1.5" data-bs-dismiss="modal" style="font-size: 0.82rem;">Batal</button>
                    <button type="submit" class="btn-bps-orange py-1.5 px-3" style="font-size: 0.82rem;">
                        <i class="bi bi-check-lg me-1"></i> Simpan Sampel Pengganti
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openApproveModal(rej) {
        document.getElementById('approveForm').action = '/admin/respondent-rejections/' + rej.id + '/approve';
        document.getElementById('acc_resp_name').innerText = rej.respondent ? (rej.respondent.family_head_name || rej.respondent.name) : '-';
        const modal = new bootstrap.Modal(document.getElementById('approveModal'));
        modal.show();
    }

    function openRejectProposalModal(rej) {
        document.getElementById('rejectProposalForm').action = '/admin/respondent-rejections/' + rej.id + '/reject';
        const modal = new bootstrap.Modal(document.getElementById('rejectProposalModal'));
        modal.show();
    }

    function openReplacementModal(rej) {
        document.getElementById('replacementForm').action = '/admin/respondent-rejections/' + rej.id + '/replacement';
        document.getElementById('rep_old_name').innerText = rej.respondent ? (rej.respondent.family_head_name || rej.respondent.name) : '-';
        document.getElementById('rep_officer_name').innerText = rej.officer ? rej.officer.name : '-';
        if (rej.respondent && rej.respondent.district) {
            document.getElementById('rep_district').value = rej.respondent.district;
        }
        const modal = new bootstrap.Modal(document.getElementById('replacementModal'));
        modal.show();
    }
</script>
@endpush
