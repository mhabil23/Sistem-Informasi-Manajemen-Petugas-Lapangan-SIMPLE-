@extends('layouts.app')

@section('title', 'Detail Kegiatan & Pembagian Tugas')
@section('page_title', 'Detail Kegiatan & Penugasan')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="text-decoration-none">SIMPEL</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.assignments.index') }}" class="text-decoration-none">Survei &amp; Sensus</a></li>
    <li class="breadcrumb-item active" aria-current="page">Detail &amp; Pembagian Tugas</li>
@endsection

@push('styles')
<style>
/* Bento Grid Layout & Cards */
.bento-card-clean {
    background: #FFFFFF;
    border-radius: 20px;
    border: 1px solid #E2E8F0;
    box-shadow: 0 4px 16px rgba(15, 23, 42, 0.03);
    transition: all 0.22s ease;
}

/* Action Buttons */
.btn-bps-orange {
    background: #F37021;
    color: #FFFFFF !important;
    border: none;
    font-weight: 700;
    border-radius: 999px;
    padding: 0.55rem 1.25rem;
    box-shadow: 0 4px 14px rgba(243, 112, 33, 0.25);
    transition: all 0.2s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    text-decoration: none;
}
.btn-bps-orange:hover {
    background: #E05D0E;
    color: #FFFFFF !important;
    transform: translateY(-1px);
    box-shadow: 0 6px 18px rgba(243, 112, 33, 0.35);
}

/* Fixed Bento Table Card (No Horizontal Scroll / Anti-Geser) */
.bento-table-card {
    background: #FFFFFF;
    border-radius: 20px;
    border: 1px solid #E2E8F0;
    box-shadow: 0 4px 18px rgba(15, 23, 42, 0.03);
    overflow: hidden;
    width: 100%;
}
.bento-table-header {
    padding: 1rem 1.25rem;
    border-bottom: 1px solid #E2E8F0;
    background: #FAFAFA;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.75rem;
}
.bento-table-container-fixed {
    width: 100%;
    overflow-x: auto;
    overflow-y: hidden;
    -webkit-overflow-scrolling: touch;
}
.bento-table-fixed {
    table-layout: fixed;
    width: 100%;
    margin-bottom: 0;
    font-size: 0.8rem;
}
@media (min-width: 768px) and (max-width: 1279.98px) {
    .bento-table-card .bento-table-fixed {
        min-width: 820px;
    }
}
.bento-table-fixed th {
    background: #F8FAFC;
    color: #475569;
    font-weight: 700;
    font-size: 0.68rem;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    padding: 0.75rem 0.5rem;
    border-bottom: 1px solid #E2E8F0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.bento-table-fixed td {
    padding: 0.75rem 0.5rem;
    vertical-align: middle;
    border-bottom: 1px solid #F1F5F9;
    font-size: 0.8rem;
    overflow: hidden;
}
.bento-table-fixed tbody tr:hover {
    background-color: #F8FAFC;
}

/* Action buttons in table */
.bento-action-btn {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #E2E8F0;
    background: #FFFFFF;
    transition: all 0.15s ease;
    text-decoration: none;
    font-size: 0.78rem;
    flex-shrink: 0;
}
.bento-action-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
}
.bento-action-btn.btn-edit {
    color: #D97706;
}
.bento-action-btn.btn-edit:hover {
    background: #FFFBEB;
    border-color: #FDE68A;
}
.bento-action-btn.btn-delete {
    color: #DC2626;
}
.bento-action-btn.btn-delete:hover {
    background: #FEF2F2;
    border-color: #FECACA;
}
.bento-action-btn.btn-deactivate {
    color: #EA580C;
}
.bento-action-btn.btn-deactivate:hover {
    background: #FFF7ED;
    border-color: #FED7AA;
}
.bento-action-btn.btn-activate {
    color: #16A34A;
}
.bento-action-btn.btn-activate:hover {
    background: #F0FDF4;
    border-color: #BBF7D0;
}

.user-avatar-circle {
    width: 36px;
    height: 36px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 0.9rem;
    background: #FFF4ED;
    color: #F37021;
    border: 1px solid rgba(243, 112, 33, 0.2);
    flex-shrink: 0;
}

/* Mobile Responsive: Stack without scroll */
@media (max-width: 767.98px) {
    .bento-table-card .bento-table-fixed thead {
        display: none;
    }
    .bento-table-card .bento-table-fixed,
    .bento-table-card .bento-table-fixed tbody,
    .bento-table-card .bento-table-fixed tr,
    .bento-table-card .bento-table-fixed td {
        display: block;
        width: 100% !important;
        text-align: left !important;
    }
    .bento-table-card .bento-table-fixed tr {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 14px;
        margin: 0.6rem auto;
        width: calc(100% - 1.2rem) !important;
        padding: 0.85rem;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.02);
        box-sizing: border-box;
    }
    .bento-table-card .bento-table-fixed td {
        border: none;
        padding: 0.25rem 0;
    }
    .bento-table-card .bento-table-fixed td:last-child {
        border-top: 1px dashed #E2E8F0;
        margin-top: 0.5rem;
        padding-top: 0.5rem;
        display: flex;
        justify-content: flex-end;
    }
    .bento-table-card .bento-table-fixed td[colspan] {
        border-top: none;
        margin-top: 0;
        justify-content: center;
        text-align: center !important;
    }
}
</style>
@endpush

@section('content')
<!-- Back Button & Header -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <a href="{{ route('admin.assignments.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-1 mb-2 d-inline-flex align-items-center gap-1.5" style="font-size: 0.78rem;">
            <i class="bi bi-arrow-left"></i> Kembali ke Daftar Kegiatan
        </a>
        <h4 class="fw-bold text-dark mb-0" style="letter-spacing: -0.015em;">{{ $assignment->title }}</h4>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @if(auth()->user()->isAdmin())
            <form method="POST" action="{{ route('admin.assignments.toggle-admin', $assignment) }}" class="d-inline">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-sm {{ $assignment->is_enabled_by_admin ? 'btn-success' : 'btn-outline-secondary' }} rounded-pill px-3 py-1.5 fw-semibold">
                    <i class="bi {{ $assignment->is_enabled_by_admin ? 'bi-toggle-on' : 'bi-toggle-off' }} me-1"></i>
                    {{ $assignment->is_enabled_by_admin ? 'Nonaktifkan Penugasan (ON)' : 'Aktifkan Penugasan (OFF)' }}
                </button>
            </form>
            <button type="button" class="btn-bps-orange shadow-sm" data-bs-toggle="modal" data-bs-target="#assignOfficerModal">
                <i class="bi bi-person-plus-fill me-1"></i> Tugaskan Petugas Baru
            </button>
        @endif
    </div>
</div>

<!-- Overview Cards Row -->
<div class="row g-3 mb-4">
    <!-- Informasi Kegiatan -->
    <div class="col-lg-8">
        <div class="bento-card-clean h-100 p-4">
            <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-3 p-1.5 text-white d-flex align-items-center justify-content-center" style="background: #F37021; width: 34px; height: 34px;">
                        <i class="bi bi-info-circle-fill"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold text-dark mb-0">Informasi Rinci Kegiatan</h6>
                        <span class="text-muted" style="font-size: 0.72rem;">Detail jadwal, cakupan wilayah, dan dasar pelaksanaan</span>
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-1.5">
                    <span class="badge {{ $assignment->visibility_status_badge_class }} px-3 py-1.5 rounded-pill" style="font-size: 0.74rem;">
                        <i class="bi bi-eye-fill me-1"></i> {{ $assignment->visibility_status_label }}
                    </span>
                    @if($assignment->status === 'ongoing')
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-1.5 rounded-pill" style="font-size: 0.74rem;">
                            <i class="bi bi-play-circle-fill me-1"></i> Sedang Berjalan
                        </span>
                    @elseif($assignment->status === 'completed')
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1.5 rounded-pill" style="font-size: 0.74rem;">
                            <i class="bi bi-check-circle-fill me-1"></i> Selesai
                        </span>
                    @elseif($assignment->status === 'draft')
                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-3 py-1.5 rounded-pill" style="font-size: 0.74rem;">
                            <i class="bi bi-pencil-square me-1"></i> Draft
                        </span>
                    @else
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-1.5 rounded-pill" style="font-size: 0.74rem;">
                            {{ ucfirst($assignment->status) }}
                        </span>
                    @endif
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-sm-4">
                    <div class="text-muted small mb-1"><i class="bi bi-calendar3 me-1 text-primary"></i> Waktu Pelaksanaan</div>
                    <div class="fw-bold text-dark small text-truncate">
                        {{ $assignment->start_date->translatedFormat('d F Y') }} &ndash; {{ $assignment->end_date->translatedFormat('d F Y') }}
                    </div>
                    <span class="badge bg-light text-secondary border rounded-pill px-2 py-0.5 mt-1" style="font-size: 0.68rem;">
                        {{ $assignment->start_date->diffInDays($assignment->end_date) + 1 }} Hari Kerja
                    </span>
                </div>
                <div class="col-sm-4">
                    <div class="text-muted small mb-1"><i class="bi bi-geo-alt-fill me-1 text-danger"></i> Lokasi Wilayah</div>
                    <div class="fw-bold text-dark small text-truncate">
                        {{ $assignment->location }}
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="text-muted small mb-1"><i class="bi bi-pie-chart-fill me-1 text-success"></i> Target Kuota Responden</div>
                    <div class="fw-bold text-dark">
                        @if($assignment->target_respondents > 0)
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1 rounded-pill" style="font-size: 0.78rem;">
                                {{ number_format($assignment->target_respondents) }} Sampel
                            </span>
                        @else
                            <span class="text-muted small">Belum Ditentukan</span>
                        @endif
                    </div>
                </div>
            </div>

            @if($assignment->basis_dipa || $assignment->st_number || $assignment->basis_st)
                <div class="border-top pt-3 mb-3">
                    <div class="text-muted small fw-bold mb-2">
                        <i class="bi bi-journal-check text-primary me-1"></i> Dasar Pelaksanaan (Laporan &amp; Pengeluaran Riil):
                    </div>
                    <div class="small text-dark mb-1">
                        <span class="text-muted">1. DIPA:</span> <strong>{{ $assignment->basis_dipa ?? '-' }}</strong>
                    </div>
                    <div class="small text-dark">
                        <span class="text-muted">2. Surat Tugas:</span> <strong>{{ $assignment->basis_st ?: ($assignment->st_number ?? '-') }}</strong>
                    </div>
                </div>
            @endif

            <div class="border-top pt-3 mb-3">
                <div class="text-muted small mb-1.5 fw-bold">
                    <i class="bi bi-diagram-3-fill text-primary me-1"></i> Skema Role Survei ({{ count($surveyRoles) }} Pilihan):
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    @include('partials._assignment_role_badges', ['roles' => $surveyRoles])
                    <span class="text-muted" style="font-size: 0.72rem;">&bull; Setiap anggota berstatus <strong>Mitra</strong> atau <strong>Organik</strong> dan dapat memegang role lapangan (PPL, PML, atau Pengawas).</span>
                </div>
            </div>

            <div class="border-top pt-3">
                <div class="text-muted small mb-1 fw-bold">Uraian / Deskripsi Petunjuk Teknis:</div>
                <p class="text-secondary small mb-0" style="white-space: pre-line; line-height: 1.6;">
                    {{ $assignment->description ?? 'Tidak ada uraian deskripsi tambahan.' }}
                </p>
            </div>
        </div>
    </div>

    <!-- Ringkasan Progres -->
    <div class="col-lg-4">
        <div class="bento-card-clean h-100 p-4 d-flex flex-column justify-content-between">
            <div>
                <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                    <div class="rounded-3 p-1.5 text-white d-flex align-items-center justify-content-center" style="background: #16A34A; width: 34px; height: 34px;">
                        <i class="bi bi-bar-chart-fill"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold text-dark mb-0">Ringkasan Progres</h6>
                        <span class="text-muted" style="font-size: 0.72rem;">Statistik capaian real-time</span>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-muted small"><i class="bi bi-people me-1 text-primary"></i> Petugas Ditugaskan:</span>
                    <strong class="text-dark fs-6">{{ $assignment->assignmentOfficers->count() }} Orang</strong>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-muted small"><i class="bi bi-file-earmark-person me-1 text-info"></i> Responden Terdata:</span>
                    <div>
                        <strong class="text-primary fs-6">{{ $assignment->respondents->count() }}</strong>
                        @if($assignment->target_respondents > 0)
                            <span class="text-muted small">/ {{ number_format($assignment->target_respondents) }}</span>
                        @else
                            <span class="text-muted small">Responden</span>
                        @endif
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-muted small"><i class="bi bi-file-earmark-check me-1 text-success"></i> BAST Diterbitkan:</span>
                    <strong class="text-success fs-6">{{ $assignment->respondentBasts->count() + $assignment->officerBasts->count() }} Dokumen</strong>
                </div>

                @if($assignment->target_respondents > 0)
                    @php
                        $respPercent = round(($assignment->respondents->count() / $assignment->target_respondents) * 100);
                    @endphp
                    <div class="border-top pt-3 mb-3">
                        <div class="d-flex justify-content-between small text-muted mb-1.5">
                            <span style="font-size: 0.76rem;">Pencapaian Kuota Responden:</span>
                            <strong class="{{ $respPercent >= 100 ? 'text-success' : 'text-primary' }}">{{ $respPercent }}%</strong>
                        </div>
                        <div class="progress" style="height: 6px; border-radius: 999px;">
                            <div class="progress-bar {{ $respPercent >= 100 ? 'bg-success' : ($respPercent >= 50 ? 'bg-primary' : 'bg-warning') }}" role="progressbar" style="width: {{ min(100, $respPercent) }}%;"></div>
                        </div>
                    </div>
                @endif

                @php
                    $totalOfficers = $assignment->assignmentOfficers->count();
                    $completedOfficers = $assignment->assignmentOfficers->where('status', 'completed')->count();
                    $percent = $totalOfficers > 0 ? round(($completedOfficers / $totalOfficers) * 100) : 0;
                @endphp
                <div class="{{ $assignment->target_respondents > 0 ? '' : 'border-top pt-3' }}">
                    <div class="d-flex justify-content-between small text-muted mb-1.5">
                        <span style="font-size: 0.76rem;">Penyelesaian Tugas Petugas:</span>
                        <strong class="text-dark">{{ $percent }}%</strong>
                    </div>
                    <div class="progress" style="height: 6px; border-radius: 999px;">
                        <div class="progress-bar bg-success" role="progressbar" style="width: {{ $percent }}%;" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
            </div>
            
            <div class="mt-3 pt-3 border-top text-center text-muted" style="font-size: 0.72rem;">
                <i class="bi bi-clock-history me-1"></i> Data diperbarui otomatis secara real-time
            </div>
        </div>
    </div>
</div>

<!-- ==============================================================
     BAGIAN 1: PEMBAGIAN TUGAS PETUGAS LAPANGAN (ANTI-GESER)
     ============================================================== -->
<div class="bento-table-card mb-4">
    <div class="bento-table-header">
        <div class="d-flex align-items-center gap-2">
            <div class="rounded-3 p-1.5 text-white d-flex align-items-center justify-content-center" style="background: #2563EB; width: 34px; height: 34px;">
                <i class="bi bi-people-fill"></i>
            </div>
            <div>
                <h6 class="fw-bold text-dark mb-0">Daftar Petugas &amp; Rincian Tugas</h6>
                <div class="d-flex flex-wrap align-items-center gap-1.5 mt-0.5">
                    <span class="text-muted" id="officerCountText" style="font-size: 0.72rem;">Total {{ $assignment->assignmentOfficers->count() }} petugas ditugaskan pada kegiatan ini</span>
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-0.5 fw-semibold" style="font-size: 0.64rem;">
                        {{ $activeOfficersCount }} Aktif
                    </span>
                    @if($inactiveOfficersCount > 0)
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-0.5 fw-semibold" style="font-size: 0.64rem;">
                            {{ $inactiveOfficersCount }} Tidak Aktif
                        </span>
                    @endif
                    @foreach($memberTypeCounts as $mType => $mCount)
                        @if($mCount > 0)
                            @php $mMeta = \App\Models\AssignmentOfficer::memberTypeBadgeMeta($mType); @endphp
                            <span class="badge {{ $mMeta['badge_class'] }} rounded-pill px-2 py-0.5 fw-semibold" style="font-size: 0.64rem; {{ $mMeta['badge_style'] }}">
                                {{ $mCount }} {{ $mMeta['label'] }}
                            </span>
                        @endif
                    @endforeach
                    @foreach($roleCounts as $rKey => $rCount)
                        @php $rMeta = \App\Models\AssignmentOfficer::roleBadgeMeta($rKey); @endphp
                        <span class="badge {{ $rMeta['badge_class'] }} rounded-pill px-2 py-0.5 fw-semibold" style="font-size: 0.64rem; {{ $rMeta['badge_style'] }}" title="{{ $rMeta['full_label'] }}">
                            {{ $rCount }} {{ $rMeta['short_label'] }}
                        </span>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap ms-auto">
            <!-- Filter Status Keanggotaan (Mitra / Organik) -->
            <select id="filterOfficerMemberType" class="form-select form-select-sm rounded-pill" style="width: 135px; font-size: 0.78rem;" onchange="filterOfficerTable()">
                <option value="">-- Semua Status --</option>
                <option value="mitra">Mitra</option>
                <option value="organik">Organik</option>
            </select>

            <!-- Filter Role (PPL / PML / Pengawas Kab.) -->
            <select id="filterOfficerRole" class="form-select form-select-sm rounded-pill" style="width: 155px; font-size: 0.78rem;" onchange="filterOfficerTable()">
                <option value="">-- Semua Role --</option>
                @foreach($allRoleOptions as $roleKey => $roleDesc)
                    @php $roleMeta = \App\Models\AssignmentOfficer::roleBadgeMeta($roleKey); @endphp
                    @if(in_array($roleKey, $surveyRoles, true) || array_key_exists($roleKey, $roleCounts))
                        <option value="{{ strtolower($roleKey) }}">{{ $roleMeta['short_label'] }}</option>
                    @endif
                @endforeach
                <option value="unassigned">Belum Pilih Role</option>
            </select>

            <!-- Filter Keaktifan Petugas -->
            <select id="filterOfficerActive" class="form-select form-select-sm rounded-pill" style="width: 130px; font-size: 0.78rem;" onchange="filterOfficerTable()">
                <option value="">-- Keaktifan --</option>
                <option value="active">Aktif</option>
                <option value="inactive">Tidak Aktif</option>
            </select>

            <!-- Filter Status Tugas -->
            <select id="filterOfficerStatus" class="form-select form-select-sm rounded-pill" style="width: 130px; font-size: 0.78rem;" onchange="filterOfficerTable()">
                <option value="">-- Pilih Status --</option>
                <option value="pending">Menunggu</option>
                <option value="in_progress">Berjalan</option>
                <option value="completed">Selesai</option>
            </select>

            <!-- Filter Nama / Nomor HP Petugas -->
            <div class="input-group input-group-sm" style="width: 185px;">
                <span class="input-group-text bg-white border-end-0 text-muted ps-2.5">
                    <i class="bi bi-search"></i>
                </span>
                <input type="text" 
                       id="filterOfficerName" 
                       class="form-control border-start-0 ps-1" 
                       placeholder="Cari nama petugas..." 
                       style="font-size: 0.78rem;"
                       oninput="filterOfficerTable()">
                <button type="button" class="btn btn-outline-secondary border-start-0 text-muted" id="btnResetOfficerFilter" onclick="resetOfficerFilter()" title="Hapus pencarian" style="display: none;">
                    <i class="bi bi-x-circle-fill"></i>
                </button>
            </div>

            @if(auth()->user()->isAdmin())
                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3 py-1 d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#assignOfficerModal">
                    <i class="bi bi-plus-lg"></i> Tambah Petugas
                </button>
            @endif
        </div>
    </div>

    <div class="bento-table-container-fixed">
        <table class="table bento-table-fixed align-middle mb-0" id="officersTable">
            <thead>
                <tr>
                    <th style="width: {{ auth()->user()->isAdmin() ? '17%' : '19%' }};">Petugas Lapangan</th>
                    <th class="text-center" style="width: {{ auth()->user()->isAdmin() ? '8%' : '9%' }};">Status</th>
                    <th style="width: {{ auth()->user()->isAdmin() ? '13%' : '15%' }};">Role</th>
                    <th style="width: {{ auth()->user()->isAdmin() ? '12%' : '13%' }};"><i class="bi bi-house-door me-1 text-secondary"></i>Wilayah Asal</th>
                    <th style="width: {{ auth()->user()->isAdmin() ? '12%' : '13%' }};"><i class="bi bi-geo-alt-fill me-1 text-danger"></i>Wilayah Tugas</th>
                    <th class="text-center" style="width: {{ auth()->user()->isAdmin() ? '8%' : '9%' }};">Keaktifan</th>
                    <th class="text-center" style="width: {{ auth()->user()->isAdmin() ? '9%' : '10%' }};">Status Tugas</th>
                    <th style="width: {{ auth()->user()->isAdmin() ? '11%' : '12%' }};">Catatan Progres</th>
                    @if(auth()->user()->isAdmin())
                        <th class="text-end pe-3" style="width: 10%;">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($assignment->assignmentOfficers as $officerAssigned)
                    @php
                        $officerUser = $officerAssigned->user;
                        $officerName = $officerUser ? $officerUser->name : 'Petugas Lapangan (Dihapus / Tidak Ditemukan)';
                        $officerPhone = $officerUser ? ($officerUser->phone ?? '-') : '-';
                        $officerInitial = strtoupper(substr($officerName, 0, 1));
                        $isMemberActive = (bool) ($officerAssigned->is_active ?? true);
                        $memberType = $officerAssigned->resolved_member_type;
                        $typeMeta = \App\Models\AssignmentOfficer::memberTypeBadgeMeta($memberType);
                        $memberRoles = $officerAssigned->roles_list;
                        $memberRolesToken = !empty($memberRoles)
                            ? '|' . implode('|', array_map('strtolower', $memberRoles)) . '|'
                            : '|unassigned|';
                        $rawTask = trim((string) ($officerAssigned->specific_task ?? ''));
                        $redundantTasks = ['mitra/ ppl', 'mitra/pml', 'mitra/ pml', 'mitra / ppl', 'mitra / pml', 'ppl', 'pml', 'pcl', 'pengawas kabupaten'];
                        $showExtraTask = $rawTask !== '' && !in_array(strtolower($rawTask), $redundantTasks, true)
                            && strtolower($rawTask) !== strtolower(implode(', ', $memberRoles));
                        $originLoc = $officerAssigned->resolved_origin_location;
                        $destLoc = $officerAssigned->resolved_destination_location;
                        $editPayload = [
                            'id' => $officerAssigned->id,
                            'member_type' => $memberType,
                            'origin_location' => $originLoc,
                            'destination_location' => $destLoc,
                            'specific_task' => $officerAssigned->specific_task,
                            'status' => $officerAssigned->status,
                            'is_active' => $isMemberActive,
                            'progress_notes' => $officerAssigned->progress_notes,
                            'activity_roles' => $memberRoles,
                            'user' => ['name' => $officerName],
                        ];
                    @endphp
                    <tr class="officer-table-row" 
                        style="{{ !$isMemberActive ? 'opacity: 0.72; background-color: #f8fafc;' : '' }}"
                        data-name="{{ strtolower($officerName) }}" 
                        data-phone="{{ strtolower($officerPhone !== '-' ? $officerPhone : '') }}" 
                        data-member-type="{{ strtolower($memberType) }}"
                        data-active="{{ $isMemberActive ? 'active' : 'inactive' }}"
                        data-status="{{ $officerAssigned->status }}"
                        data-roles="{{ $memberRolesToken }}"
                        data-origin="{{ strtolower($originLoc) }}"
                        data-destination="{{ strtolower($destLoc) }}"
                        data-task="{{ strtolower(($officerAssigned->specific_task ?? '') . ' ' . $memberType . ' ' . implode(' ', $memberRoles) . ' ' . $originLoc . ' ' . $destLoc) }}">
                        <td>
                            <div class="d-flex align-items-center gap-2 overflow-hidden">
                                <div class="user-avatar-circle">
                                    {{ $officerInitial }}
                                </div>
                                <div class="overflow-hidden">
                                    <div class="fw-bold text-dark text-truncate" style="font-size: 0.86rem;" title="{{ $officerName }}">
                                        {{ $officerName }}
                                    </div>
                                    <div class="small text-muted text-truncate">
                                        <i class="bi bi-telephone me-0.5"></i> {{ $officerPhone }}
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="text-center">
                            <span class="badge {{ $typeMeta['badge_class'] }} rounded-pill px-2.5 py-0.5 fw-semibold text-nowrap"
                                  style="font-size: 0.7rem; {{ $typeMeta['badge_style'] }}">
                                <i class="bi {{ $typeMeta['icon'] }} me-1"></i>{{ $typeMeta['label'] }}
                            </span>
                        </td>
                        <td>
                            @if(empty($memberRoles))
                                @if(auth()->user()->isAdmin())
                                    <button type="button"
                                            class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2.5 py-1 fw-semibold d-inline-flex align-items-center gap-1"
                                            style="font-size: 0.7rem; cursor: pointer;"
                                            onclick='openEditOfficerModal(@json($editPayload))'
                                            title="Klik untuk memilih Role petugas">
                                        <i class="bi bi-exclamation-circle-fill"></i> Pilih Role
                                    </button>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2.5 py-1 fw-semibold d-inline-flex align-items-center gap-1" style="font-size: 0.7rem;">
                                        <i class="bi bi-exclamation-circle-fill"></i> Pilih Role
                                    </span>
                                @endif
                            @else
                                @include('partials._assignment_role_badges', ['roles' => $memberRoles])
                                @if($showExtraTask)
                                    <div class="text-muted text-truncate mt-1" style="font-size: 0.71rem;" title="{{ $rawTask }}">
                                        {{ $rawTask }}
                                    </div>
                                @endif
                            @endif
                        </td>
                        <!-- Wilayah Asal -->
                        <td>
                            <div class="d-flex align-items-center gap-1.5 overflow-hidden" title="Wilayah Asal: {{ $originLoc }}">
                                <span class="badge bg-light text-secondary border px-1.5 py-0.5 rounded-pill flex-shrink-0" style="font-size: 0.65rem;">
                                    <i class="bi bi-house-door me-0.5 text-secondary"></i> Asal
                                </span>
                                <span class="fw-semibold text-dark text-truncate" style="font-size: 0.8rem;">
                                    {{ $originLoc }}
                                </span>
                            </div>
                        </td>

                        <!-- Wilayah Tugas -->
                        <td>
                            @if(empty($destLoc))
                                @if(auth()->user()->isAdmin())
                                    <button type="button"
                                            class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2.5 py-1 fw-semibold d-inline-flex align-items-center gap-1"
                                            style="font-size: 0.7rem; cursor: pointer;"
                                            onclick='openEditOfficerModal(@json($editPayload))'
                                            title="Klik untuk mengisi Wilayah Tugas petugas">
                                        <i class="bi bi-exclamation-triangle-fill"></i> Isi Wilayah Tugas
                                    </button>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2.5 py-1 fw-semibold d-inline-flex align-items-center gap-1" style="font-size: 0.7rem;">
                                        <i class="bi bi-exclamation-triangle-fill"></i> Isi Wilayah Tugas
                                    </span>
                                @endif
                            @else
                                <div class="d-flex align-items-center gap-1.5 overflow-hidden" title="Wilayah Tugas: {{ $destLoc }}">
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-1.5 py-0.5 rounded-pill flex-shrink-0" style="font-size: 0.65rem;">
                                        <i class="bi bi-geo-alt-fill me-0.5 text-primary"></i> Tugas
                                    </span>
                                    <span class="fw-semibold text-primary text-truncate" style="font-size: 0.8rem;">
                                        {{ $destLoc }}
                                    </span>
                                </div>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($isMemberActive)
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-0.5 rounded-pill text-nowrap" style="font-size: 0.7rem;">
                                    <i class="bi bi-check-circle-fill me-0.5"></i> Aktif
                                </span>
                            @else
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-0.5 rounded-pill text-nowrap" style="font-size: 0.7rem;">
                                    <i class="bi bi-slash-circle-fill me-0.5"></i> Tidak Aktif
                                </span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($officerAssigned->status === 'completed')
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-0.5 rounded-pill" style="font-size: 0.7rem;">
                                    <i class="bi bi-check-circle-fill me-0.5"></i> Selesai
                                </span>
                            @elseif($officerAssigned->status === 'in_progress')
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-0.5 rounded-pill" style="font-size: 0.7rem;">
                                    <i class="bi bi-play-circle-fill me-0.5"></i> Berjalan
                                </span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-0.5 rounded-pill" style="font-size: 0.7rem;">
                                    <i class="bi bi-clock me-0.5"></i> Menunggu
                                </span>
                            @endif
                        </td>
                        <td>
                            <div class="small text-muted fst-italic text-truncate" title="{{ $officerAssigned->progress_notes }}">
                                {{ $officerAssigned->progress_notes ?? 'Belum ada catatan progres.' }}
                            </div>
                        </td>
                        @if(auth()->user()->isAdmin())
                            <td class="text-end pe-3">
                                <div class="d-inline-flex gap-1 align-items-center justify-content-end">
                                    <!-- Toggle Aktif / Tidak Aktif -->
                                    <form method="POST"
                                          action="{{ route('admin.assignments.officers.toggle-active', [$assignment, $officerAssigned]) }}"
                                          class="d-inline"
                                          onsubmit="return confirm('{{ $isMemberActive ? 'Nonaktifkan petugas ' . addslashes($officerName) . ' dari kegiatan ini? Data histori tetap tersimpan.' : 'Aktifkan kembali petugas ' . addslashes($officerName) . ' pada kegiatan ini?' }}');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="bento-action-btn {{ $isMemberActive ? 'btn-deactivate' : 'btn-activate' }}"
                                                title="{{ $isMemberActive ? 'Nonaktifkan Petugas' : 'Aktifkan Kembali' }}"
                                                data-bs-toggle="tooltip">
                                            <i class="bi {{ $isMemberActive ? 'bi-person-slash' : 'bi-person-check-fill' }}"></i>
                                        </button>
                                    </form>

                                    <!-- Edit Rincian Tugas -->
                                    <button type="button" 
                                            class="bento-action-btn btn-edit" 
                                            title="Edit Rincian Tugas &amp; Role" 
                                            data-bs-toggle="tooltip"
                                            onclick='openEditOfficerModal(@json($editPayload))'>
                                        <i class="bi bi-pencil-square"></i>
                                    </button>

                                    <!-- Batalkan / Hapus Penugasan -->
                                    <form method="POST" 
                                          action="{{ route('admin.assignments.officers.remove', [$assignment, $officerAssigned]) }}" 
                                          class="d-inline" 
                                          onsubmit="return confirm('Batalkan penugasan untuk {{ addslashes($officerName) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" 
                                                class="bento-action-btn btn-delete" 
                                                title="Batalkan Penugasan" 
                                                data-bs-toggle="tooltip">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ auth()->user()->isAdmin() ? '9' : '8' }}" class="text-center py-5 text-muted">
                            <i class="bi bi-person-x display-5 text-secondary opacity-50 d-block mb-2"></i>
                            <div class="fw-bold text-dark">Belum ada petugas yang ditugaskan pada kegiatan ini.</div>
                            <div class="small">Klik tombol "Tambah Petugas" di atas untuk menambahkan petugas penanggung jawab.</div>
                        </td>
                    </tr>
                @endforelse

                <!-- Baris Saat Pencarian Petugas Tidak Ditemukan -->
                <tr id="officerSearchNotFoundRow" style="display: none;">
                    <td colspan="{{ auth()->user()->isAdmin() ? '9' : '8' }}" class="text-center py-4 text-muted">
                        <i class="bi bi-search text-secondary opacity-50 d-block mb-1 fs-3"></i>
                        <div class="fw-bold text-dark" style="font-size: 0.88rem;">Tidak ada petugas yang cocok</div>
                        <div class="small text-muted">Coba ubah kata kunci pencarian nama, filter role, keaktifan, atau filter status.</div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- ==============================================================
     BAGIAN 2: RESPONDEN TERKAIT KEGIATAN INI (ANTI-GESER)
     ============================================================== -->
<div class="bento-table-card mb-4">
    <div class="bento-table-header">
        <div class="d-flex align-items-center gap-2">
            <div class="rounded-3 p-1.5 text-white d-flex align-items-center justify-content-center" style="background: #0D9488; width: 34px; height: 34px;">
                <i class="bi bi-file-earmark-person-fill"></i>
            </div>
            <div>
                <h6 class="fw-bold text-dark mb-0">Responden yang Terdata pada Kegiatan Ini</h6>
                <span class="text-muted" id="respondentCountText" style="font-size: 0.72rem;">Total {{ $assignment->respondents->count() }} responden terdaftar</span>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap ms-auto">
            <!-- Filter Nama / Alamat Responden -->
            <div class="input-group input-group-sm" style="width: 240px;">
                <span class="input-group-text bg-white border-end-0 text-muted ps-2.5">
                    <i class="bi bi-search"></i>
                </span>
                <input type="text" 
                       id="filterRespondentSearch" 
                       class="form-control border-start-0 ps-1" 
                       placeholder="Cari nama responden / alamat..." 
                       style="font-size: 0.78rem;"
                       oninput="filterRespondentTable()">
                <button type="button" class="btn btn-outline-secondary border-start-0 text-muted" id="btnResetRespondentFilter" onclick="resetRespondentFilter()" title="Hapus pencarian" style="display: none;">
                    <i class="bi bi-x-circle-fill"></i>
                </button>
            </div>
        </div>
    </div>

    <div class="bento-table-container-fixed">
        <table class="table bento-table-fixed align-middle mb-0" id="respondentsTable">
            <thead>
                <tr>
                    <th style="width: 25%;">Nama Responden</th>
                    <th style="width: 20%;">Instansi</th>
                    <th style="width: 27%;">Alamat</th>
                    <th style="width: 16%;">Petugas Penginput</th>
                    <th style="width: 12%;">Tanggal</th>
                </tr>
            </thead>
            <tbody>
                @forelse($assignment->respondents as $resp)
                    @php
                        $respOfficerName = $resp->officer ? $resp->officer->name : 'Petugas Tidak Diketahui';
                    @endphp
                    <tr class="respondent-table-row"
                        data-name="{{ strtolower($resp->name) }}"
                        data-agency="{{ strtolower($resp->agency ?? '') }}"
                        data-address="{{ strtolower($resp->address ?? '') }}"
                        data-officer="{{ strtolower($respOfficerName) }}">
                        <td>
                            <div class="fw-bold text-dark text-truncate" title="{{ $resp->name }}">{{ $resp->name }}</div>
                        </td>
                        <td>
                            <span class="badge bg-light text-primary border rounded-pill px-2 py-0.5 text-truncate d-inline-block" style="max-width: 100%;">
                                {{ $resp->agency }}
                            </span>
                        </td>
                        <td>
                            <div class="small text-secondary text-truncate" title="{{ $resp->address }}">{{ $resp->address }}</div>
                        </td>
                        <td>
                            <div class="small fw-semibold text-dark text-truncate d-flex align-items-center gap-1">
                                <i class="bi bi-person text-secondary flex-shrink-0"></i>
                                <span class="text-truncate">{{ $respOfficerName }}</span>
                            </div>
                        </td>
                        <td>
                            <span class="small text-muted">{{ $resp->input_date ? $resp->input_date->format('d/m/Y') : '-' }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted small">
                            <i class="bi bi-inbox text-secondary opacity-50 d-block mb-1" style="font-size: 1.5rem;"></i>
                            Belum ada responden yang diinput untuk kegiatan ini.
                        </td>
                    </tr>
                @endforelse

                <!-- Baris Saat Pencarian Responden Tidak Ditemukan -->
                <tr id="respondentSearchNotFoundRow" style="display: none;">
                    <td colspan="5" class="text-center py-4 text-muted">
                        <i class="bi bi-search text-secondary opacity-50 d-block mb-1 fs-3"></i>
                        <div class="fw-bold text-dark" style="font-size: 0.88rem;">Tidak ada responden yang cocok</div>
                        <div class="small text-muted">Coba ubah kata kunci pencarian nama atau alamat.</div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

@if(auth()->user()->isAdmin())
<!-- ==============================================================
     MODAL TUGASKAN PETUGAS BARU
     ============================================================== -->
@php
    $modalRoleOptions = collect($allRoleOptions)
        ->filter(fn($desc, $key) => in_array($key, $surveyRoles, true) || array_key_exists($key, $roleCounts))
        ->all();
@endphp
<div class="modal fade" id="assignOfficerModal" tabindex="-1" aria-labelledby="assignOfficerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow" style="border-radius: 20px; overflow: hidden;">
            <div class="modal-header bg-light border-bottom px-4 py-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-3 p-1.5 text-white d-flex align-items-center justify-content-center" style="background: #F37021; width: 32px; height: 32px;">
                        <i class="bi bi-person-plus-fill"></i>
                    </div>
                    <h5 class="modal-title fw-bold text-dark mb-0" id="assignOfficerModalLabel" style="font-size: 1rem;">
                        Tugaskan Petugas Baru
                    </h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="{{ route('admin.assignments.officers.assign', $assignment) }}" onsubmit="return validateAssignOfficerForm(this)">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <label class="form-label small fw-bold text-dark mb-0">
                                PILIH PETUGAS LAPANGAN / ORGANIK <span class="text-danger">*</span>
                            </label>
                            <div class="d-flex align-items-center gap-1">
                                <button type="button" class="btn btn-primary btn-sm py-0.5 px-2.5 rounded-pill active" id="btnAssignModeSingle" style="font-size: 0.72rem;" onclick="switchAssignMode('single')">
                                    <i class="bi bi-person me-1"></i>Pilih 1 Petugas
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm py-0.5 px-2.5 rounded-pill" id="btnAssignModeMulti" style="font-size: 0.72rem;" onclick="switchAssignMode('multi')">
                                    <i class="bi bi-people me-1"></i>Pilih Banyak (Multi)
                                </button>
                            </div>
                        </div>

                        <!-- Mode 1: Pilih 1 Petugas (Dropdown - Default) -->
                        <div id="assignSingleContainer">
                            <select name="user_id" id="assign_user_id" class="form-select" onchange="onAssignSingleUserChanged(this)">
                                <option value="">-- Pilih Petugas / Pegawai --</option>
                                @foreach($availableOfficers as $officer)
                                    @php
                                        $uType = \App\Models\AssignmentOfficer::resolveMemberType(null, null, [], $officer->role, $officer->position, $officer->nik);
                                        $isOrganik = ($uType === \App\Models\AssignmentOfficer::TYPE_ORGANIK);
                                        $fieldRole = $isOrganik ? 'PML' : 'PCL / PPL';
                                    @endphp
                                    <option value="{{ $officer->id }}" 
                                            data-member-type="{{ $uType }}" 
                                            data-field-role="{{ $fieldRole }}"
                                            data-origin="{{ $officer->resolved_origin_location }}"
                                            data-district="{{ $officer->district ?? '' }}"
                                            data-village="{{ $officer->village ?? '' }}">
                                        {{ $officer->name }} ({{ $uType }} &bull; {{ $fieldRole }} &bull; {{ $officer->phone ?? $officer->username }})
                                    </option>
                                @endforeach
                            </select>
                            @if($availableOfficers->isEmpty())
                                <small class="text-danger mt-1 d-block" style="font-size: 0.72rem;">Semua petugas aktif telah ditugaskan pada kegiatan ini.</small>
                            @endif
                        </div>

                        <!-- Mode 2: Multi-Picker Checkbox List -->
                        <div id="assignMultiContainer" class="d-none">
                            @include('partials._officer_multi_picker', [
                                'officers' => $availableOfficers,
                                'prefix' => 'assign_modal',
                                'inputName' => 'user_ids[]',
                                'inputIdPrefix' => 'assign_user_',
                                'checkboxClass' => 'assign-modal-officer-checkbox',
                                'title' => 'PILIH BANYAK PETUGAS SEKALIGUS',
                                'required' => false,
                                'maxHeight' => '220px',
                                'emptyText' => 'Semua petugas aktif telah ditugaskan pada kegiatan ini.',
                                'hintText' => '* Filter berdasarkan <strong>PML</strong>, <strong>PCL / PPL</strong>, <strong>Organik</strong>, atau <strong>Mitra</strong> untuk memilih semua, per peran, maupun mencentang sebagian petugas saja.',
                                'onSelectionChange' => 'onAssignModalSelectionChanged',
                                'onGroupSelect' => 'onAssignModalGroupSelected',
                            ])
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark mb-1">STATUS PETUGAS (STATUS KEANGGOTAAN)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0">
                                <i class="bi bi-person-badge text-secondary" id="assign_officer_badge_icon"></i>
                            </span>
                            <input type="text" id="assign_officer_member_type_display" class="form-control bg-light fw-semibold text-dark border-start-0" value="-- Otomatis mengikuti akun petugas --" readonly>
                        </div>
                        <input type="hidden" name="member_type" id="assign_officer_member_type" value="">
                        <div class="form-text text-muted mt-1" style="font-size: 0.71rem;">
                            <i class="bi bi-shield-lock-fill text-secondary me-1"></i>Status (<strong>Mitra</strong> atau <strong>Organik</strong>) terdeteksi otomatis dari akun dan terkunci untuk menghindari kesalahan input.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark mb-1">ROLE PETUGAS (PILIH 1 PERAN UTAMA: PPL, PML, ATAU PENGAWAS KAB.) <span class="text-danger">*</span></label>
                        @include('partials._assignment_role_checkboxes', [
                            'roleOptions' => $modalRoleOptions,
                            'inputName' => 'activity_roles[]',
                            'checkboxClass' => 'assign-role-checkbox',
                            'selectedRoles' => [$surveyRoles[0] ?? 'PPL'],
                            'idPrefix' => 'assign_role_',
                            'inputType' => 'radio',
                        ])
                        <div class="form-text text-muted mt-1" style="font-size: 0.71rem;">
                            <i class="bi bi-info-circle me-1"></i>Pilih 1 peran utama petugas pada kegiatan ini (1 orang = 1 peran).
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark mb-1">
                                <i class="bi bi-house-door text-secondary me-1"></i>WILAYAH ASAL (OPSIONAL)
                            </label>
                            <input type="text" name="origin_location" id="assign_origin_location" class="form-control" placeholder="Contoh: Kecamatan Lasusua">
                            <small class="text-muted" style="font-size: 0.7rem;">Otomatis terisi dari profil domisili petugas.</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark mb-1">
                                <i class="bi bi-geo-alt-fill text-danger me-1"></i>WILAYAH TUGAS (OPSIONAL)
                            </label>
                            <input type="text" name="destination_location" id="assign_destination_location" class="form-control" value="" placeholder="Contoh: Kecamatan Wawo (kosongkan jika diisi nanti)">
                            <small class="text-muted" style="font-size: 0.7rem;">Wilayah spesifik penugasan survei.</small>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark mb-1">CATATAN TUGAS TAMBAHAN (OPSIONAL)</label>
                        <textarea name="specific_task" class="form-control" rows="2" placeholder="Contoh: Wilayah Dusun Timur / konfirmasi lapangan (opsional, otomatis terisi jika dikosongkan)."></textarea>
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-bold text-dark mb-1">CATATAN AWAL (OPSIONAL)</label>
                        <input type="text" name="progress_notes" class="form-control" placeholder="Contoh: Telah berkoordinasi dengan kepala desa setempat.">
                    </div>
                </div>
                <div class="modal-footer bg-light border-top px-4 py-3">
                    <button type="button" class="btn btn-light rounded-pill px-3.5" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-bps-orange" {{ $availableOfficers->isEmpty() ? 'disabled' : '' }}>
                        <i class="bi bi-check2-circle me-1"></i> Simpan Penugasan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==============================================================
     MODAL EDIT RINCIAN TUGAS PETUGAS
     ============================================================== -->
<div class="modal fade" id="editOfficerTaskModal" tabindex="-1" aria-labelledby="editOfficerTaskModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius: 20px; overflow: hidden;">
            <div class="modal-header bg-light border-bottom px-4 py-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-3 p-1.5 text-white d-flex align-items-center justify-content-center" style="background: #D97706; width: 32px; height: 32px;">
                        <i class="bi bi-pencil-square"></i>
                    </div>
                    <h5 class="modal-title fw-bold text-dark mb-0" id="editOfficerTaskModalLabel" style="font-size: 1rem;">
                        Perbarui Status &amp; Role Petugas
                    </h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editOfficerTaskForm" method="POST" onsubmit="return ensureRoleSelected(this, 'edit-role-checkbox')">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark mb-1">NAMA PETUGAS</label>
                        <input type="text" id="edit_officer_name" class="form-control bg-light" readonly disabled>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark mb-1">STATUS PETUGAS (STATUS KEANGGOTAAN)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0">
                                <i class="bi bi-shield-lock-fill text-secondary"></i>
                            </span>
                            <input type="text" id="edit_officer_member_type_display" class="form-control bg-light fw-semibold text-dark border-start-0" readonly>
                        </div>
                        <input type="hidden" id="edit_officer_member_type" name="member_type" value="">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark mb-1">ROLE SURVEI (PILIH 1 PERAN UTAMA: PPL, PML, ATAU PENGAWAS KAB.) <span class="text-danger">*</span></label>
                        @include('partials._assignment_role_checkboxes', [
                            'roleOptions' => $modalRoleOptions,
                            'inputName' => 'activity_roles[]',
                            'checkboxClass' => 'edit-role-checkbox',
                            'selectedRoles' => [],
                            'idPrefix' => 'edit_role_',
                            'inputType' => 'radio',
                        ])
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark mb-1">
                                <i class="bi bi-house-door text-secondary me-1"></i>WILAYAH ASAL (OPSIONAL)
                            </label>
                            <input type="text" name="origin_location" id="edit_officer_origin_location" class="form-control" placeholder="Contoh: Kecamatan Lasusua">
                            <small class="text-muted" style="font-size: 0.7rem;">Wilayah domisili / keberangkatan petugas.</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark mb-1">
                                <i class="bi bi-geo-alt-fill text-danger me-1"></i>WILAYAH TUGAS (OPSIONAL)
                            </label>
                            <input type="text" name="destination_location" id="edit_officer_destination_location" class="form-control" placeholder="Contoh: Kecamatan Wawo">
                            <small class="text-muted" style="font-size: 0.7rem;">Wilayah sasaran penugasan lapangan.</small>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark mb-1">CATATAN TUGAS TAMBAHAN (OPSIONAL)</label>
                        <textarea id="edit_officer_task" name="specific_task" class="form-control" rows="2" placeholder="Catatan tugas spesifik tambahan (opsional)..."></textarea>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark mb-1">STATUS KEAKTIFAN <span class="text-danger">*</span></label>
                            <select id="edit_officer_is_active" name="is_active" class="form-select" required>
                                <option value="1">Aktif (Tampil ke Petugas)</option>
                                <option value="0">Tidak Aktif (Disembunyikan, Histori Aman)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark mb-1">STATUS PENYELESAIAN <span class="text-danger">*</span></label>
                            <select id="edit_officer_status" name="status" class="form-select" required>
                                <option value="pending">Menunggu (Pending)</option>
                                <option value="in_progress">Sedang Berjalan (In Progress)</option>
                                <option value="completed">Selesai (Completed)</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-bold text-dark mb-1">CATATAN PROGRES</label>
                        <textarea id="edit_officer_notes" name="progress_notes" class="form-control" rows="2" placeholder="Catatan perkembangan tugas..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top px-4 py-3">
                    <button type="button" class="btn btn-light rounded-pill px-3.5" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-bps-orange">
                        <i class="bi bi-check2-circle me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
    function openEditOfficerModal(officerAssigned) {
        document.getElementById('editOfficerTaskForm').action = '/admin/assignments/{{ $assignment->id }}/officers/' + officerAssigned.id;
        document.getElementById('edit_officer_name').value = (officerAssigned.user && officerAssigned.user.name) ? officerAssigned.user.name : 'Petugas Lapangan';
        const memType = officerAssigned.member_type === 'Organik' ? 'Organik' : 'Mitra';
        document.getElementById('edit_officer_member_type').value = memType;
        const editDisplay = document.getElementById('edit_officer_member_type_display');
        if (editDisplay) {
            editDisplay.value = memType === 'Organik' ? 'Pegawai Organik BPS' : 'Mitra Statistik BPS';
        }
        document.getElementById('edit_officer_task').value = officerAssigned.specific_task || '';
        const editOriginInput = document.getElementById('edit_officer_origin_location');
        if (editOriginInput) editOriginInput.value = officerAssigned.origin_location || '';
        const editDestInput = document.getElementById('edit_officer_destination_location');
        if (editDestInput) editDestInput.value = officerAssigned.destination_location || '';
        document.getElementById('edit_officer_is_active').value = officerAssigned.is_active === false ? '0' : '1';
        document.getElementById('edit_officer_status').value = officerAssigned.status;
        document.getElementById('edit_officer_notes').value = officerAssigned.progress_notes || '';

        const roles = Array.isArray(officerAssigned.activity_roles) ? officerAssigned.activity_roles : [];
        const primaryRole = roles[0] || officerAssigned.activity_role || '';
        document.querySelectorAll('#editOfficerTaskModal .edit-role-checkbox').forEach(cb => {
            cb.checked = (primaryRole !== '' && cb.value === primaryRole);
        });

        const modal = new bootstrap.Modal(document.getElementById('editOfficerTaskModal'));
        modal.show();
    }

    function onAssignModalSelectionChanged(selected) {
        const typeDisplay = document.getElementById('assign_officer_member_type_display');
        const typeHidden = document.getElementById('assign_officer_member_type');
        const badgeIcon = document.getElementById('assign_officer_badge_icon');

        const count = selected.length;
        const organikCount = selected.filter(s => s.memberType === 'Organik').length;
        const mitraCount = selected.filter(s => s.memberType === 'Mitra').length;

        if (typeDisplay && typeHidden) {
            if (count === 0) {
                typeDisplay.value = '-- Otomatis mengikuti akun petugas --';
                typeHidden.value = '';
                if (badgeIcon) badgeIcon.className = 'bi bi-person-badge text-secondary';
            } else if (count === 1) {
                const singleType = selected[0].memberType;
                typeDisplay.value = singleType === 'Organik' ? 'Pegawai Organik BPS' : 'Mitra Statistik BPS';
                typeHidden.value = singleType;
                if (badgeIcon) {
                    badgeIcon.className = singleType === 'Organik' ? 'bi bi-briefcase-fill text-success' : 'bi bi-person-check-fill text-info';
                }
            } else {
                const parts = [];
                if (organikCount > 0) parts.push(`${organikCount} Organik`);
                if (mitraCount > 0) parts.push(`${mitraCount} Mitra`);
                typeDisplay.value = `Otomatis per akun (${parts.join(', ')})`;
                typeHidden.value = '';
                if (badgeIcon) badgeIcon.className = 'bi bi-people-fill text-primary';
            }
        }

        if (count === 1) {
            const singleRoleTarget = (selected[0].memberType === 'Organik') ? 'PML' : 'PPL';
            document.querySelectorAll('#assignOfficerModal .assign-role-checkbox').forEach(cb => {
                cb.checked = (cb.value === singleRoleTarget);
            });
        }
    }

    function switchAssignMode(mode) {
        const singleContainer = document.getElementById('assignSingleContainer');
        const multiContainer = document.getElementById('assignMultiContainer');
        const btnSingle = document.getElementById('btnAssignModeSingle');
        const btnMulti = document.getElementById('btnAssignModeMulti');
        const singleSelect = document.getElementById('assign_user_id');

        if (mode === 'multi') {
            singleContainer.classList.add('d-none');
            multiContainer.classList.remove('d-none');
            if (singleSelect) singleSelect.disabled = true;
            const originInput = document.getElementById('assign_origin_location');
            if (originInput) {
                originInput.value = '';
                originInput.readOnly = true;
                originInput.placeholder = 'Otomatis mengikuti Wilayah Asal di Manajemen Pengguna';
            }
            document.querySelectorAll('.assign-modal-officer-checkbox').forEach(cb => cb.disabled = false);
            btnMulti.classList.add('btn-primary', 'active');
            btnMulti.classList.remove('btn-outline-secondary');
            btnSingle.classList.remove('btn-primary', 'active');
            btnSingle.classList.add('btn-outline-secondary');
            if (typeof onAssignModalSelectionChanged === 'function') {
                const selected = [];
                document.querySelectorAll('.assign-modal-officer-checkbox:checked').forEach(cb => {
                    selected.push({
                        id: cb.value,
                        memberType: cb.getAttribute('data-member-type') || 'Mitra',
                        fieldRole: cb.getAttribute('data-field-role') || 'PCL / PPL'
                    });
                });
                onAssignModalSelectionChanged('assign_modal', selected);
            }
        } else {
            multiContainer.classList.add('d-none');
            singleContainer.classList.remove('d-none');
            const originInput = document.getElementById('assign_origin_location');
            if (originInput) {
                originInput.readOnly = false;
                originInput.placeholder = 'Contoh: Kecamatan Lasusua';
            }
            if (singleSelect) {
                singleSelect.disabled = false;
                onAssignSingleUserChanged(singleSelect);
            }
            document.querySelectorAll('.assign-modal-officer-checkbox').forEach(cb => cb.disabled = true);
            btnSingle.classList.add('btn-primary', 'active');
            btnSingle.classList.remove('btn-outline-secondary');
            btnMulti.classList.remove('btn-primary', 'active');
            btnMulti.classList.add('btn-outline-secondary');
        }
    }

    function onAssignSingleUserChanged(selectEl) {
        if (!selectEl) return;
        const opt = selectEl.options[selectEl.selectedIndex];
        const memberType = opt ? (opt.getAttribute('data-member-type') || '') : '';
        const typeDisplay = document.getElementById('assign_officer_member_type_display');
        const typeHidden = document.getElementById('assign_officer_member_type');
        const badgeIcon = document.getElementById('assign_officer_badge_icon');

        if (!memberType) {
            if (typeDisplay) typeDisplay.value = '-- Otomatis mengikuti akun petugas --';
            if (typeHidden) typeHidden.value = '';
            if (badgeIcon) badgeIcon.className = 'bi bi-person-badge text-secondary';
            return;
        }

        if (typeDisplay) {
            typeDisplay.value = (memberType === 'Organik') ? 'Pegawai Organik BPS' : 'Mitra Statistik BPS';
        }
        if (typeHidden) {
            typeHidden.value = memberType;
        }
        if (badgeIcon) {
            badgeIcon.className = (memberType === 'Organik') ? 'bi bi-briefcase-fill text-success' : 'bi bi-person-check-fill text-info';
        }

        const targetRole = (memberType === 'Organik') ? 'PML' : 'PPL';
        document.querySelectorAll('#assignOfficerModal .assign-role-checkbox').forEach(cb => {
            cb.checked = (cb.value === targetRole);
        });

        const originInput = document.getElementById('assign_origin_location');
        if (originInput && opt) {
            const resolvedOrigin = opt.getAttribute('data-origin') || '';
            if (resolvedOrigin) {
                originInput.value = resolvedOrigin;
            } else {
                const district = opt.getAttribute('data-district') || '';
                const village = opt.getAttribute('data-village') || '';
                if (district && district.toLowerCase() !== 'match') {
                    originInput.value = district + (village ? ' (' + village + ')' : '');
                } else {
                    originInput.value = (memberType === 'Organik') ? 'BPS Kolaka Utara' : 'Kolaka Utara';
                }
            }
        }
    }

    // Default mode: disable multi checkboxes initially so single select user_id is submitted
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.assign-modal-officer-checkbox').forEach(cb => cb.disabled = true);
    });

    function onAssignModalGroupSelected(groupKey) {
        let targetRole = 'PPL';
        if (groupKey === 'pml' || groupKey === 'organik') {
            targetRole = 'PML';
        }
        document.querySelectorAll('#assignOfficerModal .assign-role-checkbox').forEach(cb => {
            cb.checked = (cb.value === targetRole);
        });
    }

    function validateAssignOfficerForm(formEl) {
        const isMulti = document.getElementById('assignMultiContainer') && !document.getElementById('assignMultiContainer').classList.contains('d-none');
        if (isMulti) {
            const officerChecked = formEl.querySelectorAll('.assign-modal-officer-checkbox:checked').length;
            if (officerChecked === 0) {
                alert('Pilih minimal satu petugas atau pegawai untuk ditugaskan.');
                return false;
            }
        } else {
            const singleSelect = document.getElementById('assign_user_id');
            if (!singleSelect || !singleSelect.value) {
                alert('Pilih petugas atau pegawai terlebih dahulu.');
                if (singleSelect) singleSelect.focus();
                return false;
            }
        }
        return ensureRoleSelected(formEl, 'assign-role-checkbox');
    }

    function ensureRoleSelected(formEl, checkboxClass) {
        const checked = formEl.querySelectorAll('.' + checkboxClass + ':checked').length;
        if (checked === 0) {
            alert('Pilih salah satu role untuk anggota kegiatan ini.');
            return false;
        }
        return true;
    }

    // Filter Petugas Lapangan (Nama, Telepon, Role Mitra/Organik, Tugas Spesifik, Keaktifan, Status)
    function filterOfficerTable() {
        const query = (document.getElementById('filterOfficerName').value || '').toLowerCase().trim();
        const memberTypeFilter = (document.getElementById('filterOfficerMemberType')?.value || '').toLowerCase().trim();
        const roleFilter = (document.getElementById('filterOfficerRole')?.value || '').toLowerCase().trim();
        const activeFilter = (document.getElementById('filterOfficerActive')?.value || '').toLowerCase().trim();
        const status = (document.getElementById('filterOfficerStatus').value || '').trim();
        const rows = document.querySelectorAll('.officer-table-row');
        const notFoundRow = document.getElementById('officerSearchNotFoundRow');
        const resetBtn = document.getElementById('btnResetOfficerFilter');
        const countText = document.getElementById('officerCountText');
        const totalCount = {{ $assignment->assignmentOfficers->count() }};
        let visibleCount = 0;

        if (resetBtn) {
            resetBtn.style.display = (query !== '') ? 'inline-block' : 'none';
        }

        rows.forEach(row => {
            const name = row.getAttribute('data-name') || '';
            const phone = row.getAttribute('data-phone') || '';
            const rowMemberType = row.getAttribute('data-member-type') || '';
            const rowActive = row.getAttribute('data-active') || '';
            const rowStatus = row.getAttribute('data-status') || '';
            const rowRoles = row.getAttribute('data-roles') || '';
            const task = row.getAttribute('data-task') || '';
            const origin = row.getAttribute('data-origin') || '';
            const dest = row.getAttribute('data-destination') || '';

            const matchesQuery = !query || name.includes(query) || phone.includes(query) || task.includes(query) || origin.includes(query) || dest.includes(query);
            const matchesMemberType = !memberTypeFilter || rowMemberType === memberTypeFilter;
            const matchesRole = !roleFilter || rowRoles.includes('|' + roleFilter + '|');
            const matchesActive = !activeFilter || rowActive === activeFilter;
            const matchesStatus = !status || rowStatus === status;

            if (matchesQuery && matchesMemberType && matchesRole && matchesActive && matchesStatus) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        if (notFoundRow) {
            notFoundRow.style.display = (visibleCount === 0 && rows.length > 0) ? '' : 'none';
        }

        if (countText) {
            if (query || memberTypeFilter || roleFilter || activeFilter || status) {
                countText.innerHTML = `Menampilkan <strong class="text-primary">${visibleCount}</strong> dari ${totalCount} petugas`;
            } else {
                countText.innerText = `Total ${totalCount} petugas ditugaskan pada kegiatan ini`;
            }
        }
    }

    function resetOfficerFilter() {
        const input = document.getElementById('filterOfficerName');
        if (input) {
            input.value = '';
            input.focus();
        }
        filterOfficerTable();
    }

    // Filter Responden (Nama, Instansi, Alamat, Petugas)
    function filterRespondentTable() {
        const query = (document.getElementById('filterRespondentSearch').value || '').toLowerCase().trim();
        const rows = document.querySelectorAll('.respondent-table-row');
        const notFoundRow = document.getElementById('respondentSearchNotFoundRow');
        const resetBtn = document.getElementById('btnResetRespondentFilter');
        const countText = document.getElementById('respondentCountText');
        const totalCount = {{ $assignment->respondents->count() }};
        let visibleCount = 0;

        if (resetBtn) {
            resetBtn.style.display = (query !== '') ? 'inline-block' : 'none';
        }

        rows.forEach(row => {
            const name = row.getAttribute('data-name') || '';
            const agency = row.getAttribute('data-agency') || '';
            const address = row.getAttribute('data-address') || '';
            const officer = row.getAttribute('data-officer') || '';

            const matches = !query || name.includes(query) || agency.includes(query) || address.includes(query) || officer.includes(query);

            if (matches) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        if (notFoundRow) {
            notFoundRow.style.display = (visibleCount === 0 && rows.length > 0) ? '' : 'none';
        }

        if (countText) {
            if (query) {
                countText.innerHTML = `Menampilkan <strong class="text-teal text-success">${visibleCount}</strong> dari ${totalCount} responden`;
            } else {
                countText.innerText = `Total ${totalCount} responden terdaftar`;
            }
        }
    }

    function resetRespondentFilter() {
        const input = document.getElementById('filterRespondentSearch');
        if (input) {
            input.value = '';
            input.focus();
        }
        filterRespondentTable();
    }
</script>
@endpush
