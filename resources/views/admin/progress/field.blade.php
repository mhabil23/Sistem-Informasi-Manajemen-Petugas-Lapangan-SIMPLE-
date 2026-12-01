@extends('layouts.app')

@section('title', 'Progres Pendataan Lapangan - SIMPEL')
@section('page_title', 'Progres Pendataan Lapangan')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="text-decoration-none">Admin</a></li>
    <li class="breadcrumb-item">Monitoring Progres</li>
    <li class="breadcrumb-item active" aria-current="page">Progres Pendataan Lapangan</li>
@endsection

@push('styles')
<style>
/* Bento Cards & Stat Cards */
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
    padding: 1.25rem;
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.02);
    display: flex;
    align-items: center;
    gap: 1.1rem;
    height: 100%;
}
.bento-stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.4rem;
    flex-shrink: 0;
}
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
    transform: translateY(-1px);
    box-shadow: 0 6px 18px rgba(243, 112, 33, 0.35);
}
.bento-table-card {
    background: #FFFFFF;
    border-radius: 20px;
    border: 1px solid #E2E8F0;
    box-shadow: 0 4px 18px rgba(15, 23, 42, 0.03);
    overflow: hidden;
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
.bento-table-fixed {
    table-layout: fixed;
    width: 100%;
    margin-bottom: 0;
    font-size: 0.82rem;
}
.bento-table-fixed th {
    background: #F8FAFC;
    color: #475569;
    font-weight: 700;
    font-size: 0.7rem;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    padding: 0.8rem 0.6rem;
    border-bottom: 1px solid #E2E8F0;
}
.bento-table-fixed td {
    padding: 0.85rem 0.6rem;
    vertical-align: middle;
    border-bottom: 1px solid #F1F5F9;
    font-size: 0.82rem;
}
.bento-table-fixed tbody tr:hover {
    background-color: #F8FAFC;
}
.progress-thin {
    height: 7px;
    border-radius: 999px;
    background-color: #E2E8F0;
    overflow: hidden;
}
.btn-bps-detail {
    background: #EFF6FF;
    color: #1D4ED8 !important;
    border: 1px solid #BFDBFE;
    font-weight: 600;
    transition: all 0.2s ease;
}
.btn-bps-detail:hover {
    background: #DBEAFE;
    color: #1E40AF !important;
    border-color: #93C5FD;
    transform: translateY(-1px);
}
@keyframes pulseDanger {
    0%, 100% {
        transform: scale(1);
        opacity: 1;
    }
    50% {
        transform: scale(1.18);
        opacity: 0.85;
    }
}
.animate-pulse-danger {
    animation: pulseDanger 1.5s infinite;
}
.bento-table-fixed {
    min-width: 820px;
}
@media (max-width: 767.98px) {
    .bento-stat-card {
        padding: 0.9rem;
        gap: 0.75rem;
    }
    .bento-table-header {
        padding: 0.85rem 1rem;
        flex-direction: column;
        align-items: stretch;
    }
    #progressTabs {
        flex-wrap: wrap;
        gap: 0.4rem !important;
    }
    #progressTabs .nav-item {
        flex: 1 1 100%;
    }
    #progressTabs .nav-link {
        width: 100%;
        text-align: left;
        font-size: 0.78rem;
        padding: 0.5rem 0.85rem !important;
    }
    .bento-table-fixed {
        min-width: 0 !important;
        table-layout: auto !important;
    }
    .bento-table-fixed thead {
        display: none;
    }
    .bento-table-fixed,
    .bento-table-fixed tbody,
    .bento-table-fixed tr,
    .bento-table-fixed td {
        display: block;
        width: 100% !important;
    }
    .bento-table-fixed tbody tr {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 14px;
        margin: 0.65rem auto;
        width: calc(100% - 1.3rem) !important;
        padding: 0.75rem 0.9rem;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
        box-sizing: border-box;
    }
    .bento-table-fixed tbody td {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        text-align: right !important;
        padding: 0.4rem 0;
        border-bottom: 1px solid #F1F5F9;
        white-space: normal !important;
    }
    .bento-table-fixed tbody td::before {
        content: attr(data-label);
        font-weight: 700;
        font-size: 0.72rem;
        color: #64748B;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        text-align: left;
        flex-shrink: 0;
    }
    .bento-table-fixed tbody td[colspan]::before {
        display: none;
    }
    .bento-table-fixed tbody td[colspan] {
        display: block;
        text-align: center !important;
        border-bottom: none;
    }
    .bento-table-fixed tbody td:last-child {
        border-bottom: none;
        padding-bottom: 0.1rem;
    }
    .bento-table-fixed tbody td > div {
        max-width: 100%;
    }
}
</style>
@endpush

@section('content')
<div class="container-fluid px-0">

    <!-- ==============================================================
         NOTIFIKASI MELAYANG (TOAST 30 DETIK): PENOLAKAN RESPONDEN BARU
         ============================================================== -->
    @if(isset($pendingRejections) && $pendingRejections->isNotEmpty())
        <div id="pendingRejectionToastContainer" class="position-fixed top-0 end-0 p-3" style="z-index: 1095; max-width: 440px; width: 100%;">
            <div id="rejectionToast" class="toast show shadow-lg border-0 rounded-4 overflow-hidden" role="alert" aria-live="assertive" aria-atomic="true" style="background: #FFFFFF; border-left: 5px solid #EF4444 !important; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.18), 0 10px 10px -5px rgba(0, 0, 0, 0.08) !important;">
                <div class="toast-header bg-danger bg-opacity-10 text-danger border-0 py-2.5 px-3 d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <span class="spinner-grow spinner-grow-sm text-danger" role="status" style="width: 9px; height: 9px;"></span>
                        <strong class="text-danger fw-bold" style="font-size: 0.84rem;">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i> Penolakan Responden Baru!
                        </strong>
                    </div>
                    <div class="d-flex align-items-center gap-1.5">
                        <span id="toastTimerBadge" class="badge bg-secondary bg-opacity-25 text-dark rounded-pill font-monospace" style="font-size: 0.68rem;">30s</span>
                        <button type="button" class="btn-close btn-close-sm" aria-label="Close" onclick="closeRejectionToast()"></button>
                    </div>
                </div>
                <div class="toast-body p-3">
                    <div class="text-dark mb-2" style="font-size: 0.82rem; line-height: 1.45;">
                        Terdapat <strong>{{ $pendingRejections->count() }} responden</strong> yang dilaporkan <strong>Menolak</strong> oleh petugas lapangan dan membutuhkan verifikasi/ACC Admin:
                    </div>
                    <div class="list-group list-group-flush mb-2.5 rounded-3 border overflow-hidden" style="max-height: 160px; overflow-y: auto;">
                        @foreach($pendingRejections->take(4) as $pr)
                            <div class="list-group-item py-1.5 px-2.5 d-flex justify-content-between align-items-center gap-2" style="font-size: 0.74rem;">
                                <div class="text-truncate">
                                    <strong class="text-dark d-block text-truncate">{{ $pr->respondent->name ?? 'Responden' }}</strong>
                                    <span class="text-muted" style="font-size: 0.68rem;">
                                        Petugas: <span class="fw-semibold text-secondary">{{ $pr->officer->name ?? '-' }}</span> &bull; {{ $pr->rejection_date ? $pr->rejection_date->format('d/m/Y') : '' }}
                                    </span>
                                </div>
                                <button type="button"
                                        class="btn btn-sm btn-outline-danger py-0.5 px-2 rounded-pill flex-shrink-0 btn-open-officer-modal"
                                        data-officer-id="{{ $pr->officer_id }}"
                                        data-officer-name="{{ $pr->officer->name ?? '' }}"
                                        data-highlight-respondent="{{ $pr->respondent_id }}"
                                        style="font-size: 0.68rem;">
                                    Periksa <i class="bi bi-arrow-right"></i>
                                </button>
                            </div>
                        @endforeach
                    </div>
                    <!-- Countdown progress bar 30 seconds -->
                    <div class="progress mb-1" style="height: 4px; background-color: #E2E8F0; border-radius: 999px; overflow: hidden;">
                        <div id="toastProgressBar" class="progress-bar bg-danger" role="progressbar" style="width: 100%; transition: width 0.1s linear;"></div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center text-muted" style="font-size: 0.65rem;">
                        <span>Notifikasi menutup otomatis dalam <span id="toastSecondsLeft">30</span> detik</span>
                        <a href="javascript:void(0)" onclick="closeRejectionToast()" class="text-decoration-none text-muted">Tutup sekarang</a>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- ==============================================================
         1. FILTER & SEARCH BAR
         ============================================================== -->
    <div class="bento-card-clean p-3 mb-4">
        <form method="GET" action="{{ route('admin.progress.field') }}" class="row g-2 align-items-center">
            <!-- Filter Kegiatan -->
            <div class="col-xl-3 col-lg-3 col-md-6">
                <select name="assignment_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">-- Pilih Kegiatan Lapangan --</option>
                    @foreach($assignments as $asgn)
                        <option value="{{ $asgn->id }}" {{ $selectedAssignmentId == $asgn->id ? 'selected' : '' }}>
                            {{ $asgn->title }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Wilayah Kecamatan -->
            <div class="col-xl-2 col-lg-2 col-md-6">
                <select name="district" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">-- Pilih Wilayah Kecamatan --</option>
                    @foreach($districts as $d)
                        <option value="{{ $d }}" {{ $selectedDistrict == $d ? 'selected' : '' }}>{{ $d }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Peran Petugas -->
            <div class="col-xl-2 col-lg-2 col-md-4">
                <select name="officer_role" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">-- Pilih Peran Petugas --</option>
                    <option value="PPL" {{ $selectedRole === 'PPL' ? 'selected' : '' }}>Pendata Lapangan (PPL)</option>
                    <option value="PML" {{ $selectedRole === 'PML' ? 'selected' : '' }}>Pengawas / Pemeriksa (PML)</option>
                    <option value="Pengawas Kabupaten" {{ $selectedRole === 'Pengawas Kabupaten' ? 'selected' : '' }}>Pengawas Kabupaten</option>
                    <option value="PCL" {{ $selectedRole === 'PCL' ? 'selected' : '' }}>Pencacah Lapangan (PCL)</option>
                </select>
            </div>

            <!-- Filter Status Capaian -->
            <div class="col-xl-2 col-lg-2 col-md-4">
                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">-- Pilih Status Capaian --</option>
                    <option value="completed" {{ $statusFilter === 'completed' ? 'selected' : '' }}>Selesai (100%)</option>
                    <option value="in_progress" {{ $statusFilter === 'in_progress' ? 'selected' : '' }}>Sedang Berjalan (&gt;0%)</option>
                    <option value="slow" {{ $statusFilter === 'slow' ? 'selected' : '' }}>Perlu Follow-Up (&lt;50%)</option>
                    <option value="not_started" {{ $statusFilter === 'not_started' ? 'selected' : '' }}>Belum Berjalan (0%)</option>
                </select>
            </div>

            <!-- Cari Petugas & Tombol Aksi -->
            <div class="col-xl-3 col-lg-3 col-md-8">
                <div class="input-group input-group-sm">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari nama, HP, NIP..." value="{{ $search }}">
                    <button type="submit" class="btn text-white fw-bold px-3 d-flex align-items-center gap-1" style="background: var(--bps-orange, #F37021);" title="Terapkan Pencarian">
                        <i class="bi bi-search"></i>
                        <span>Cari</span>
                    </button>
                    @if($selectedAssignmentId || $selectedDistrict || $selectedRole || $statusFilter || $search)
                        <a href="{{ route('admin.progress.field') }}" class="btn btn-outline-secondary px-2.5 d-flex align-items-center justify-content-center" title="Reset Semua Filter">
                            <i class="bi bi-arrow-clockwise"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    <!-- ==============================================================
         2. DUA TAB UTAMA: MONITORING PER PETUGAS VS PER KECAMATAN
         ============================================================== -->
    <div class="bento-table-card mb-4">
        <div class="bento-table-header">
            <!-- Nav Tabs -->
            <ul class="nav nav-pills gap-2" id="progressTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active rounded-pill px-3 py-1.5 fw-bold" id="tab-officers-link" data-bs-toggle="pill" data-bs-target="#tab-officers" type="button" role="tab">
                        <i class="bi bi-person-lines-fill me-1.5"></i> Progres per Petugas Lapangan ({{ count($officerProgressList) }})
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link rounded-pill px-3 py-1.5 fw-bold" id="tab-teams-link" data-bs-toggle="pill" data-bs-target="#tab-teams" type="button" role="tab">
                        <i class="bi bi-people-fill me-1.5 text-primary"></i> Progres per Tim Lapangan ({{ count($teamProgressList) }})
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link rounded-pill px-3 py-1.5 fw-bold" id="tab-districts-link" data-bs-toggle="pill" data-bs-target="#tab-districts" type="button" role="tab">
                        <i class="bi bi-geo-alt-fill me-1.5 text-danger"></i> Sebaran per Kecamatan (15 Wilayah)
                    </button>
                </li>
            </ul>

            <!-- Tombol Export Excel -->
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('admin.progress.field.export', ['assignment_id' => $selectedAssignmentId, 'district' => $selectedDistrict]) }}" class="btn btn-sm btn-outline-success rounded-pill px-3 py-1.5 fw-semibold" style="font-size: 0.8rem;">
                    <i class="bi bi-file-earmark-spreadsheet-fill me-1"></i> Unduh Rekap (CSV/Excel)
                </a>
            </div>
        </div>

        <div class="tab-content" id="progressTabsContent">

            <!-- ======================================================
                 TAB 1: PROGRES PER PETUGAS LAPANGAN
                 ====================================================== -->
            <div class="tab-pane fade show active" id="tab-officers" role="tabpanel">
                <div class="table-responsive">
                    <table class="table bento-table-fixed align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 24%;"><i class="bi bi-person-fill text-primary me-1"></i> Petugas Lapangan</th>
                                <th style="width: 15%;"><i class="bi bi-pin-map-fill text-danger me-1"></i> Wilayah Tugas</th>
                                <th class="text-center" style="width: 10%;"><i class="bi bi-bullseye me-1"></i> Target</th>
                                <th class="text-center" style="width: 10%;"><i class="bi bi-check-circle-fill text-success me-1"></i> Realisasi</th>
                                <th style="width: 16%;"><i class="bi bi-graph-up me-1 text-primary"></i> Capaian (%)</th>
                                <th class="text-center" style="width: 10%;">Status</th>
                                <th class="text-end pe-3" style="width: 15%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($officerProgressList as $item)
                                @php
                                    $off = $item['officer'];
                                    $pct = $item['percentage'];
                                    $barColor = $pct >= 100 ? 'bg-success' : ($pct >= 50 ? 'bg-primary' : ($pct > 0 ? 'bg-warning' : 'bg-danger'));
                                    $badgeRole = $item['role'] === 'PML' ? 'bg-info-subtle text-info border-info-subtle' : 'bg-primary-subtle text-primary border-primary-subtle';
                                @endphp
                                <tr>
                                    <!-- Nama Petugas -->
                                    <td data-label="Petugas">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="rounded-circle bg-light text-dark fw-bold border d-flex align-items-center justify-content-center flex-shrink-0" style="width: 32px; height: 32px; font-size: 0.78rem;">
                                                {{ strtoupper(substr($off->name, 0, 1)) }}
                                            </div>
                                            <div class="text-truncate">
                                                <div class="fw-bold text-dark text-truncate" style="font-size: 0.84rem;">
                                                    {{ $off->name }}
                                                </div>
                                                <div class="d-flex flex-wrap align-items-center gap-1.5 mt-0.5">
                                                    @include('partials._assignment_role_badges', [
                                                        'roles' => $item['roles_list'] ?? [$item['role']],
                                                        'size' => 'xs',
                                                    ])
                                                    @if($off->phone)
                                                        <span class="text-muted font-monospace" style="font-size: 0.68rem;">
                                                            <i class="bi bi-telephone text-secondary me-0.5"></i>{{ $off->phone }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Wilayah Tugas -->
                                    <td data-label="Wilayah">
                                        @if(!empty($item['districts']))
                                            <div class="d-flex flex-wrap gap-1">
                                                @foreach($item['districts'] as $dist)
                                                    <span class="badge bg-light text-dark border rounded-pill px-2 py-0.5" style="font-size: 0.67rem;">
                                                        <i class="bi bi-geo-alt-fill text-danger me-0.5"></i>{{ $dist }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-muted" style="font-size: 0.75rem;">Semua Wilayah</span>
                                        @endif
                                    </td>

                                    <!-- Target -->
                                    <td class="text-center" data-label="Target">
                                        <span class="fw-bold font-monospace text-dark" style="font-size: 0.88rem;">{{ $item['target'] }}</span>
                                        <span class="text-muted d-block" style="font-size: 0.65rem;">Sampel</span>
                                    </td>

                                    <!-- Realisasi -->
                                    <td class="text-center" data-label="Realisasi">
                                        <span class="fw-bold font-monospace text-success" style="font-size: 0.88rem;">{{ $item['completed'] }}</span>
                                        <span class="text-muted d-block" style="font-size: 0.65rem;">BAST</span>
                                    </td>

                                    <!-- Persentase & Bar -->
                                    <td data-label="Capaian">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="fw-bold" style="font-size: 0.78rem;">{{ $pct }}%</span>
                                            <span class="text-muted" style="font-size: 0.68rem;">Sisa: {{ $item['pending'] }}</span>
                                        </div>
                                        <div class="progress progress-thin">
                                            <div class="progress-bar {{ $barColor }}" role="progressbar" style="width: {{ $pct }}%;" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                    </td>

                                    <!-- Status Badge -->
                                    <td class="text-center" data-label="Status">
                                        @if($pct >= 100)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1" style="font-size: 0.68rem;">
                                                <i class="bi bi-check-circle-fill me-1"></i> Tuntas
                                            </span>
                                        @elseif($pct > 0)
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1" style="font-size: 0.68rem;">
                                                <i class="bi bi-arrow-repeat me-1"></i> Aktif
                                            </span>
                                        @else
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2.5 py-1" style="font-size: 0.68rem;">
                                                <i class="bi bi-exclamation-circle-fill me-1"></i> Belum
                                            </span>
                                        @endif
                                    </td>

                                    <!-- Aksi -->
                                    <td class="text-end pe-3" data-label="Aksi">
                                        <div class="d-flex align-items-center justify-content-end gap-1.5">
                                            <!-- Tombol Detail Responden (Opsi 2) -->
                                            <button type="button"
                                                    class="btn btn-sm btn-bps-detail rounded-pill px-2.5 py-1 d-inline-flex align-items-center gap-1 btn-open-officer-modal position-relative"
                                                    data-officer-id="{{ $off->id }}"
                                                    data-officer-name="{{ $off->name }}"
                                                    data-officer-role="{{ $item['role'] }}"
                                                    data-officer-phone="{{ $off->phone }}"
                                                    title="Lihat Rincian Responden, Tanggal Pendataan & Verifikasi Penolakan">
                                                <i class="bi bi-card-checklist text-primary"></i>
                                                <span class="fw-bold" style="font-size: 0.73rem;">Detail</span>
                                                @if(!empty($item['pending_rejections_count']) && $item['pending_rejections_count'] > 0)
                                                    <span class="badge rounded-pill bg-danger border border-light animate-pulse-danger ms-0.5" style="font-size: 0.6rem;" title="{{ $item['pending_rejections_count'] }} penolakan menunggu ACC">
                                                        {{ $item['pending_rejections_count'] }} Tolak
                                                    </span>
                                                @endif
                                            </button>
                                            @if($item['wa_url'])
                                                <a href="{{ $item['wa_url'] }}" target="_blank" class="btn btn-sm btn-outline-success rounded-circle p-1 d-inline-flex align-items-center justify-content-center" style="width: 28px; height: 28px;" title="Follow-up WhatsApp">
                                                    <i class="bi bi-whatsapp"></i>
                                                </a>
                                            @endif
                                            <a href="{{ route('admin.respondents.index', ['assignment_id' => $selectedAssignmentId, 'officer_id' => $off->id]) }}" class="btn btn-sm btn-outline-secondary rounded-circle p-1 d-inline-flex align-items-center justify-content-center" style="width: 28px; height: 28px;" title="Lihat Master Data Responden">
                                                <i class="bi bi-arrow-right-short" style="font-size: 1.1rem;"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="bi bi-person-x display-6 mb-2 text-secondary opacity-50 d-block"></i>
                                        Tidak ada data petugas lapangan yang sesuai dengan filter pencarian.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ======================================================
                 TAB 2: MONITORING PROGRES PER TIM LAPANGAN (PML & PCL)
                 ====================================================== -->
            <div class="tab-pane fade" id="tab-teams" role="tabpanel">
                <div class="table-responsive">
                    <table class="table bento-table-fixed align-middle">
                        <thead>
                            <tr>
                                <th style="width: 4%;">#</th>
                                <th style="width: 25%;">KETUA TIM (PML / PENGAWAS)</th>
                                <th style="width: 20%;">ANGGOTA REGU (PCL)</th>
                                <th style="width: 13%;">WILAYAH</th>
                                <th style="width: 10%;" class="text-center">TARGET RES</th>
                                <th style="width: 10%;" class="text-center">REALISASI</th>
                                <th style="width: 18%;">CAPAIAN TIM (%)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($teamProgressList as $index => $t)
                                @php
                                    $tPct = $t['percentage'];
                                    $tBar = $tPct >= 100 ? 'bg-success' : ($tPct >= 50 ? 'bg-primary' : ($tPct > 0 ? 'bg-warning' : 'bg-secondary'));
                                @endphp
                                <tr>
                                    <td class="text-center text-muted fw-bold" style="font-size: 0.78rem;" data-label="No">{{ $index + 1 }}</td>
                                    <td data-label="Ketua Tim (PML)">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="rounded-circle p-2 bg-primary bg-opacity-10 text-primary fw-bold d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; font-size: 0.8rem;">
                                                {{ substr($t['pml']->name, 0, 1) }}
                                            </div>
                                            <div>
                                                <strong class="text-dark d-block" style="font-size: 0.85rem;">{{ $t['pml']->name }}</strong>
                                                <span class="badge bg-primary-subtle text-primary border rounded-pill px-2 py-0.5" style="font-size: 0.65rem;">
                                                    Ketua Tim / PML
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="Anggota PCL">
                                        <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                            <span class="badge bg-light text-dark border rounded-pill px-2 py-0.5" style="font-size: 0.72rem;">
                                                <i class="bi bi-person-fill text-muted me-1"></i>{{ count($t['members']) }} Anggota PCL
                                            </span>
                                        </div>
                                    </td>
                                    <td data-label="Wilayah">
                                        <span class="text-muted" style="font-size: 0.78rem;">
                                            <i class="bi bi-geo-alt me-0.5 text-danger"></i>{{ $t['district'] }}
                                        </span>
                                    </td>
                                    <td class="text-center" data-label="Target">
                                        <span class="fw-bold font-monospace text-dark" style="font-size: 0.88rem;">{{ number_format($t['target']) }}</span>
                                    </td>
                                    <td class="text-center" data-label="Realisasi">
                                        <span class="fw-bold font-monospace text-success" style="font-size: 0.88rem;">{{ number_format($t['completed']) }}</span>
                                    </td>
                                    <td data-label="Capaian Tim">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="fw-bold text-dark" style="font-size: 0.78rem;">{{ $tPct }}%</span>
                                            <a href="{{ route('admin.basts.respondents.index', ['team_id' => $t['pml']->id, 'assignment_id' => $selectedAssignmentId]) }}" class="text-decoration-none text-primary fw-semibold" style="font-size: 0.7rem;">
                                                Lihat BAST Tim <i class="bi bi-arrow-right"></i>
                                            </a>
                                        </div>
                                        <div class="progress progress-thin">
                                            <div class="progress-bar {{ $tBar }}" role="progressbar" style="width: {{ $tPct }}%;" aria-valuenow="{{ $tPct }}" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">
                                        <i class="bi bi-people display-6 d-block mb-2 text-muted opacity-50"></i>
                                        Tidak ada data tim pendataan lapangan yang sesuai filter.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ======================================================
                 TAB 3: SEBARAN PER WILAYAH KECAMATAN (15 KECAMATAN)
                 ====================================================== -->
            <div class="tab-pane fade" id="tab-districts" role="tabpanel">
                <div class="table-responsive">
                    <table class="table bento-table-fixed align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 6%;" class="text-center">No</th>
                                <th style="width: 28%;"><i class="bi bi-geo-alt-fill text-danger me-1"></i> Kecamatan (Kolaka Utara)</th>
                                <th class="text-center" style="width: 14%;"><i class="bi bi-people-fill text-primary me-1"></i> Petugas Terlibat</th>
                                <th class="text-center" style="width: 14%;"><i class="bi bi-bullseye me-1"></i> Target Sampel</th>
                                <th class="text-center" style="width: 14%;"><i class="bi bi-check-circle-fill text-success me-1"></i> Realisasi BAST</th>
                                <th style="width: 16%;"><i class="bi bi-graph-up text-primary me-1"></i> Capaian (%)</th>
                                <th class="text-center" style="width: 8%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($districtSummaries as $index => $dist)
                                @php
                                    $dPct = $dist['percentage'];
                                    $dBar = $dPct >= 100 ? 'bg-success' : ($dPct >= 50 ? 'bg-primary' : ($dPct > 0 ? 'bg-warning' : 'bg-secondary'));
                                @endphp
                                <tr>
                                    <td class="text-center text-muted fw-bold" style="font-size: 0.78rem;" data-label="No">{{ $index + 1 }}</td>
                                    <td data-label="Kecamatan">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="rounded-2 p-1 bg-light border text-danger d-flex align-items-center justify-content-center" style="width: 28px; height: 28px;">
                                                <i class="bi bi-geo-alt-fill"></i>
                                            </div>
                                            <strong class="text-dark" style="font-size: 0.85rem;">Kecamatan {{ $dist['name'] }}</strong>
                                        </div>
                                    </td>
                                    <td class="text-center" data-label="Petugas">
                                        <span class="badge bg-light text-dark border rounded-pill px-2.5 py-1 font-monospace" style="font-size: 0.72rem;">
                                            {{ $dist['officers_count'] }} Petugas
                                        </span>
                                    </td>
                                    <td class="text-center" data-label="Target">
                                        <span class="fw-bold font-monospace text-dark" style="font-size: 0.88rem;">{{ number_format($dist['total']) }}</span>
                                    </td>
                                    <td class="text-center" data-label="Realisasi BAST">
                                        <span class="fw-bold font-monospace text-success" style="font-size: 0.88rem;">{{ number_format($dist['completed']) }}</span>
                                    </td>
                                    <td data-label="Capaian">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="fw-bold text-dark" style="font-size: 0.78rem;">{{ $dPct }}%</span>
                                            <span class="text-muted" style="font-size: 0.68rem;">Sisa: {{ $dist['pending'] }}</span>
                                        </div>
                                        <div class="progress progress-thin">
                                            <div class="progress-bar {{ $dBar }}" role="progressbar" style="width: {{ $dPct }}%;" aria-valuenow="{{ $dPct }}" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                    </td>
                                    <td class="text-center" data-label="Aksi">
                                        <a href="{{ route('admin.respondents.index', ['assignment_id' => $selectedAssignmentId, 'district' => $dist['name']]) }}" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-1" style="font-size: 0.72rem;" title="Lihat Data Responden di Kecamatan Ini">
                                            Detail <i class="bi bi-arrow-right ms-0.5"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

</div>

<!-- ==============================================================
     MODAL 1: DETAIL RESPONDEN, TANGGAL PENDATAAN & PENOLAKAN PETUGAS
     ============================================================== -->
<div class="modal fade" id="officerRespondentDetailModal" tabindex="-1" aria-labelledby="officerRespondentDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <div class="modal-header border-bottom py-3 px-4 bg-light">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary fw-bold d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; font-size: 1.15rem;" id="modalOfficerAvatar">
                        P
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h5 class="modal-title fw-bold text-dark mb-0" id="modalOfficerName">Detail Responden Petugas</h5>
                            <span class="badge bg-primary-subtle text-primary border rounded-pill px-2.5 py-0.5" id="modalOfficerRole" style="font-size: 0.72rem;">PCL</span>
                        </div>
                        <div class="text-muted mt-0.5" style="font-size: 0.78rem;">
                            <span id="modalOfficerPhone"><i class="bi bi-telephone me-1"></i>-</span> &bull; 
                            <span>Monitoring Responden, Tanggal Pendataan &amp; Verifikasi Penolakan</span>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <div class="modal-body p-4">
                <!-- KPI Badges / Ringkasan Cepat -->
                <div class="row g-2 mb-3" id="modalKpiSummary">
                    <div class="col-6 col-md-3">
                        <div class="p-2.5 rounded-3 border bg-white text-center shadow-xs">
                            <div class="text-muted fw-semibold" style="font-size: 0.68rem; text-transform: uppercase;">Total Responden</div>
                            <div class="fw-bold font-monospace text-dark fs-5 mt-0.5" id="modalStatTotal">0</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2.5 rounded-3 border bg-white text-center border-success-subtle bg-success-subtle bg-opacity-10 shadow-xs">
                            <div class="text-success fw-semibold" style="font-size: 0.68rem; text-transform: uppercase;">Selesai Didata</div>
                            <div class="fw-bold font-monospace text-success fs-5 mt-0.5" id="modalStatCompleted">0</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2.5 rounded-3 border bg-white text-center border-warning-subtle bg-warning-subtle bg-opacity-10 shadow-xs">
                            <div class="text-warning-emphasis fw-semibold" style="font-size: 0.68rem; text-transform: uppercase;">Sedang Didata</div>
                            <div class="fw-bold font-monospace text-warning-emphasis fs-5 mt-0.5" id="modalStatInProgress">0</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2.5 rounded-3 border bg-white text-center border-danger-subtle bg-danger-subtle bg-opacity-10 shadow-xs">
                            <div class="text-danger fw-semibold" style="font-size: 0.68rem; text-transform: uppercase;">Menolak / Butuh ACC</div>
                            <div class="fw-bold font-monospace text-danger fs-5 mt-0.5" id="modalStatRejected">0</div>
                        </div>
                    </div>
                </div>

                <!-- Filter dan Pencarian di Dalam Modal -->
                <div class="d-flex justify-content-between align-items-center mb-3 gap-2 flex-wrap">
                    <div class="d-flex align-items-center gap-2 flex-grow-1" style="max-width: 400px;">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                            <input type="text" id="modalSearchInput" class="form-control border-start-0" placeholder="Cari nama responden, KRT, alamat, desa...">
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <select id="modalStatusFilter" class="form-select form-select-sm" style="width: auto;">
                            <option value="">Semua Status Pendataan</option>
                            <option value="selesai">Selesai Didata</option>
                            <option value="sedang_didata">Sedang Didata</option>
                            <option value="belum_didata">Belum Didata</option>
                            <option value="menolak_pending">Menolak (Pending ACC)</option>
                            <option value="menolak_approved">Nonaktif (Menolak)</option>
                        </select>
                    </div>
                </div>

                <!-- Loading State -->
                <div id="modalLoadingState" class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Memuat data...</span>
                    </div>
                    <div class="text-muted mt-2" style="font-size: 0.82rem;">Mengambil daftar responden, tanggal pendataan, dan status verifikasi...</div>
                </div>

                <!-- Tabel Responden -->
                <div class="table-responsive rounded-3 border" id="modalTableContainer" style="display: none;">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.8rem;">
                        <thead class="bg-light">
                            <tr>
                                <th style="width: 4%;" class="text-center">No</th>
                                <th style="width: 25%;">Kepala Keluarga &amp; Responden</th>
                                <th style="width: 18%;">Alamat &amp; Wilayah</th>
                                <th style="width: 13%;" class="text-center">Tgl Pendataan</th>
                                <th style="width: 16%;" class="text-center">Status Pendataan</th>
                                <th style="width: 24%;" class="text-end pe-3">Aksi / Dokumen Penolakan</th>
                            </tr>
                        </thead>
                        <tbody id="modalRespondentsTableBody">
                            <!-- Populated via JavaScript -->
                        </tbody>
                    </table>
                </div>

                <!-- Empty State -->
                <div id="modalEmptyState" class="text-center py-5 text-muted" style="display: none;">
                    <i class="bi bi-clipboard-x display-6 text-secondary opacity-50 d-block mb-2"></i>
                    <span id="modalEmptyStateText">Tidak ada data responden yang ditemukan.</span>
                </div>
            </div>

            <div class="modal-footer border-top py-2.5 px-4 bg-light d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span class="text-muted" style="font-size: 0.74rem;">
                    <i class="bi bi-info-circle text-primary me-1"></i> Responden yang berstatus <strong>Menolak</strong> dapat langsung di-ACC di sini. Sampel lama otomatis Nonaktif dan siap dibuatkan sampel pengganti.
                </span>
                <button type="button" class="btn btn-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- ==============================================================
     MODAL 2: KONFIRMASI ACC PENOLAKAN RESPONDEN (ADMIN)
     ============================================================== -->
<div class="modal fade" id="accRejectionConfirmModal" tabindex="-1" aria-labelledby="accRejectionConfirmModalLabel" aria-hidden="true" style="z-index: 1098;">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <form id="accRejectionForm" method="POST" action="">
                @csrf
                @method('PATCH')
                <div class="modal-header border-bottom py-3 px-4 bg-success bg-opacity-10">
                    <h5 class="modal-title fw-bold text-success mb-0 d-flex align-items-center gap-2">
                        <i class="bi bi-check-circle-fill"></i> ACC Surat Pernyataan Menolak
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-dark mb-2" style="font-size: 0.85rem; line-height: 1.5;">
                        Apakah Anda yakin menyetujui (ACC) penolakan untuk responden <strong id="accRespondentName" class="text-dark">Responden</strong>?
                    </p>
                    <div class="alert alert-info border-0 rounded-3 py-2 px-3 mb-3 d-flex align-items-start gap-2" style="font-size: 0.75rem;">
                        <i class="bi bi-info-circle-fill text-info flex-shrink-0 mt-0.5"></i>
                        <div>
                            <strong>Efek Otomatis Sistem:</strong>
                            <ul class="mb-0 ps-3 mt-1">
                                <li>Sampel responden lama otomatis diubah menjadi <strong>NONAKTIF</strong> di database.</li>
                                <li>Admin dapat langsung menambahkan <strong>Sampel Pengganti</strong> baru untuk petugas lapangan ini.</li>
                            </ul>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold text-dark" style="font-size: 0.78rem;">Catatan Persetujuan Admin (Opsional)</label>
                        <textarea name="admin_notes" class="form-control form-control-sm" rows="2" placeholder="Contoh: Disetujui, responden telah menandatangani surat penolakan resmi. Dibuatkan sampel pengganti."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top py-2.5 px-4 bg-light">
                    <button type="button" class="btn btn-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success btn-sm rounded-pill px-3 fw-bold">
                        <i class="bi bi-check2-circle me-1"></i> Ya, Setujui &amp; Nonaktifkan Sampel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==============================================================
     MODAL 3: TOLAK PENGAJUAN PENOLAKAN (MINTA KUNJUNGAN ULANG)
     ============================================================== -->
<div class="modal fade" id="rejectProposalConfirmModal" tabindex="-1" aria-labelledby="rejectProposalConfirmModalLabel" aria-hidden="true" style="z-index: 1098;">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <form id="rejectProposalForm" method="POST" action="">
                @csrf
                @method('PATCH')
                <div class="modal-header border-bottom py-3 px-4 bg-danger bg-opacity-10">
                    <h5 class="modal-title fw-bold text-danger mb-0 d-flex align-items-center gap-2">
                        <i class="bi bi-x-circle-fill"></i> Minta Petugas Kunjungan Ulang
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-dark mb-2" style="font-size: 0.85rem;">
                        Permohonan penolakan untuk <strong id="rejectProposalRespondentName" class="text-dark">Responden</strong> akan ditolak. Petugas lapangan diwajibkan melakukan pendekatan dan kunjungan ulang.
                    </p>
                    <div class="mb-2">
                        <label class="form-label fw-bold text-dark" style="font-size: 0.78rem;">Instruksi Kunjungan Ulang / Catatan Admin <span class="text-danger">*</span></label>
                        <textarea name="admin_notes" class="form-control form-control-sm" rows="3" required placeholder="Contoh: Lakukan pendekatan ulang bersama Kepala Dusun/PML sebelum membatalkan responden ini."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top py-2.5 px-4 bg-light">
                    <button type="button" class="btn btn-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger btn-sm rounded-pill px-3 fw-bold">
                        <i class="bi bi-arrow-repeat me-1"></i> Kirim Instruksi Kunjungan Ulang
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==============================================================
     MODAL 4: TAMBAH SAMPEL RESPONDEN PENGGANTI (ALUR B)
     ============================================================== -->
<div class="modal fade" id="createReplacementInModal" tabindex="-1" aria-labelledby="createReplacementInModalLabel" aria-hidden="true" style="z-index: 1098;">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <form id="createReplacementForm" method="POST" action="">
                @csrf
                <div class="modal-header border-bottom py-3 px-4 bg-primary bg-opacity-10">
                    <h5 class="modal-title fw-bold text-primary mb-0 d-flex align-items-center gap-2">
                        <i class="bi bi-person-plus-fill"></i> Tambah Sampel Pengganti
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-secondary border-0 py-2 px-3 mb-3 rounded-3" style="font-size: 0.75rem;">
                        Menggantikan sampel nonaktif: <strong id="replacementOldRespondentName" class="text-dark">-</strong>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark" style="font-size: 0.78rem;">Nama Kepala Keluarga (KRT) Pengganti <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-sm" required placeholder="Contoh: Ahmad Yani">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold text-dark" style="font-size: 0.78rem;">Kecamatan</label>
                            <input type="text" name="district" id="replacementDistrict" class="form-control form-control-sm" placeholder="Kecamatan">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold text-dark" style="font-size: 0.78rem;">Tanggal Pendataan <span class="text-danger">*</span></label>
                            <input type="date" name="input_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark" style="font-size: 0.78rem;">Alamat Lengkap Responden Pengganti <span class="text-danger">*</span></label>
                        <textarea name="address" class="form-control form-control-sm" rows="2" required placeholder="Dusun / RT / Desa / Jalan..."></textarea>
                    </div>
                    <div class="mb-1">
                        <label class="form-label fw-semibold text-dark" style="font-size: 0.78rem;">Nomor HP / WhatsApp (Opsional)</label>
                        <input type="text" name="phone" class="form-control form-control-sm" placeholder="Contoh: 081234567890">
                    </div>
                </div>
                <div class="modal-footer border-top py-2.5 px-4 bg-light">
                    <button type="button" class="btn btn-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold">
                        <i class="bi bi-save me-1"></i> Simpan Sampel Pengganti
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==============================================================
     MODAL 5: PREVIEW DOKUMEN SURAT PERNYATAAN PENOLAKAN PDF
     ============================================================== -->
<div class="modal fade" id="previewRejectionPdfModal" tabindex="-1" aria-labelledby="previewRejectionPdfModalLabel" aria-hidden="true" style="z-index: 1099;">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
            <div class="modal-header border-bottom py-2.5 px-4 bg-light d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-file-earmark-pdf-fill text-danger fs-5"></i>
                    <h6 class="modal-title fw-bold text-dark mb-0" id="previewPdfTitle">Surat Pernyataan Menolak Menjadi Responden</h6>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="#" id="previewPdfDownloadBtn" class="btn btn-sm btn-outline-danger rounded-pill px-3 py-1" target="_blank" download>
                        <i class="bi bi-download me-1"></i> Unduh PDF
                    </a>
                    <a href="#" id="previewPdfNewTabBtn" class="btn btn-sm btn-outline-secondary rounded-pill px-2 py-1" target="_blank" title="Buka di Tab Baru">
                        <i class="bi bi-box-arrow-up-right"></i>
                    </a>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
            <div class="modal-body p-0" style="height: 75vh; background: #525659;">
                <iframe id="rejectionPdfIframe" src="about:blank" style="width: 100%; height: 100%; border: none;"></iframe>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // ==============================================================
    // 1. LOGIKA NOTIFIKASI MELAYANG (TOAST 30 DETIK)
    // ==============================================================
    const toastContainer = document.getElementById('pendingRejectionToastContainer');
    const toastProgressBar = document.getElementById('toastProgressBar');
    const toastTimerBadge = document.getElementById('toastTimerBadge');
    const toastSecondsLeft = document.getElementById('toastSecondsLeft');
    
    if (toastContainer) {
        let totalDuration = 30; // 30 detik
        let remainingSeconds = 30;
        let updateInterval = 100; // ms
        let elapsed = 0;

        const countdownInterval = setInterval(function () {
            elapsed += (updateInterval / 1000);
            remainingSeconds = Math.max(0, Math.ceil(totalDuration - elapsed));
            let pct = Math.max(0, ((totalDuration - elapsed) / totalDuration) * 100);

            if (toastProgressBar) {
                toastProgressBar.style.width = pct + '%';
            }
            if (toastTimerBadge) {
                toastTimerBadge.textContent = remainingSeconds + 's';
            }
            if (toastSecondsLeft) {
                toastSecondsLeft.textContent = remainingSeconds;
            }

            if (elapsed >= totalDuration) {
                clearInterval(countdownInterval);
                closeRejectionToast();
            }
        }, updateInterval);

        window.closeRejectionToast = function () {
            clearInterval(countdownInterval);
            toastContainer.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
            toastContainer.style.opacity = '0';
            toastContainer.style.transform = 'translateY(-20px)';
            setTimeout(() => {
                toastContainer.remove();
            }, 400);
        };
    }

    // ==============================================================
    // 2. MODAL DETAIL RESPONDEN PETUGAS & STATUS PENDATAAN (AJAX)
    // ==============================================================
    let currentOfficerRespondents = [];
    let highlightRespondentId = null;

    const detailModalEl = document.getElementById('officerRespondentDetailModal');
    const detailModal = detailModalEl ? new bootstrap.Modal(detailModalEl) : null;

    const modalOfficerName = document.getElementById('modalOfficerName');
    const modalOfficerRole = document.getElementById('modalOfficerRole');
    const modalOfficerPhone = document.getElementById('modalOfficerPhone');
    const modalOfficerAvatar = document.getElementById('modalOfficerAvatar');

    const modalStatTotal = document.getElementById('modalStatTotal');
    const modalStatCompleted = document.getElementById('modalStatCompleted');
    const modalStatInProgress = document.getElementById('modalStatInProgress');
    const modalStatRejected = document.getElementById('modalStatRejected');

    const modalLoadingState = document.getElementById('modalLoadingState');
    const modalTableContainer = document.getElementById('modalTableContainer');
    const modalEmptyState = document.getElementById('modalEmptyState');
    const modalEmptyStateText = document.getElementById('modalEmptyStateText');
    const modalTableBody = document.getElementById('modalRespondentsTableBody');

    const modalSearchInput = document.getElementById('modalSearchInput');
    const modalStatusFilter = document.getElementById('modalStatusFilter');

    // Handler tombol Buka Detail Petugas
    document.querySelectorAll('.btn-open-officer-modal').forEach(btn => {
        btn.addEventListener('click', function () {
            const officerId = this.dataset.officerId;
            const officerName = this.dataset.officerName || 'Petugas Lapangan';
            const officerRole = this.dataset.officerRole || 'Petugas';
            const officerPhone = this.dataset.officerPhone || '-';
            highlightRespondentId = this.dataset.highlightRespondent || null;

            if (modalOfficerName) modalOfficerName.textContent = 'Detail Responden: ' + officerName;
            if (modalOfficerRole) modalOfficerRole.textContent = officerRole;
            if (modalOfficerPhone) modalOfficerPhone.innerHTML = '<i class="bi bi-telephone me-1"></i>' + (officerPhone !== '-' ? officerPhone : 'Tidak ada nomor');
            if (modalOfficerAvatar) modalOfficerAvatar.textContent = officerName.charAt(0).toUpperCase();

            // Reset form filter dalam modal
            if (modalSearchInput) modalSearchInput.value = '';
            if (modalStatusFilter) modalStatusFilter.value = '';

            // Tampilkan loading
            if (modalLoadingState) modalLoadingState.style.display = 'block';
            if (modalTableContainer) modalTableContainer.style.display = 'none';
            if (modalEmptyState) modalEmptyState.style.display = 'none';

            if (detailModal) detailModal.show();

            // Fetch data responden via AJAX
            const assignmentId = '{{ $selectedAssignmentId }}';
            const district = '{{ $selectedDistrict }}';
            let url = `/admin/field-progress/officers/${officerId}/respondents?`;
            if (assignmentId) url += `assignment_id=${encodeURIComponent(assignmentId)}&`;
            if (district) url += `district=${encodeURIComponent(district)}&`;

            fetch(url, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
                .then(async res => {
                    const contentType = res.headers.get('content-type') || '';
                    if (!contentType.includes('application/json')) {
                        const errorHtml = await res.text();
                        throw new Error('Respon server tidak berformat JSON (Status: ' + res.status + ')');
                    }
                    return res.json();
                })
                .then(data => {
                    if (data.success) {
                        currentOfficerRespondents = data.respondents || [];

                        // Update KPI
                        if (modalStatTotal) modalStatTotal.textContent = data.counts.total || 0;
                        if (modalStatCompleted) modalStatCompleted.textContent = data.counts.completed || 0;
                        if (modalStatInProgress) modalStatInProgress.textContent = data.counts.in_progress || 0;
                        if (modalStatRejected) modalStatRejected.textContent = (data.counts.rejected_pending || 0) + (data.counts.rejected_approved || 0);

                        renderRespondentsTable(currentOfficerRespondents);
                    } else {
                        throw new Error(data.message || 'Gagal memuat data');
                    }
                })
                .catch(err => {
                    if (modalLoadingState) modalLoadingState.style.display = 'none';
                    if (modalEmptyState) {
                        modalEmptyState.style.display = 'block';
                        if (modalEmptyStateText) modalEmptyStateText.textContent = 'Terjadi kesalahan saat memuat data: ' + err.message;
                    }
                });
        });
    });

    // Render tabel responden dalam modal
    function renderRespondentsTable(respondents) {
        if (modalLoadingState) modalLoadingState.style.display = 'none';

        if (!respondents || respondents.length === 0) {
            if (modalTableContainer) modalTableContainer.style.display = 'none';
            if (modalEmptyState) {
                modalEmptyState.style.display = 'block';
                if (modalEmptyStateText) modalEmptyStateText.textContent = 'Tidak ada responden yang sesuai dengan kriteria filter.';
            }
            return;
        }

        if (modalEmptyState) modalEmptyState.style.display = 'none';
        if (modalTableContainer) modalTableContainer.style.display = 'block';

        let html = '';
        respondents.forEach((r, idx) => {
            const isHighlighted = (highlightRespondentId && parseInt(highlightRespondentId) === parseInt(r.id));
            const rowClass = isHighlighted ? 'table-warning border-start border-warning border-3' : '';

            // Aksi penolakan & berkas
            let actionHtml = '';
            const rej = r.rejection;

            if (rej && rej.status === 'pending') {
                actionHtml = `
                    <div class="d-flex align-items-center justify-content-end gap-1 flex-wrap">
                        <button type="button" class="btn btn-xs btn-outline-danger rounded-pill px-2 py-1 btn-preview-pdf" data-preview-url="${rej.preview_url}" data-download-url="${rej.download_url}" data-title="Surat Pernyataan Menolak - ${escapeHtml(r.name)}" style="font-size: 0.68rem;" title="Lihat PDF Surat Pernyataan Menolak">
                            <i class="bi bi-file-earmark-pdf-fill me-0.5"></i> Surat PDF
                        </button>
                        <button type="button" class="btn btn-xs btn-success rounded-pill px-2.5 py-1 btn-acc-rejection fw-bold" data-approve-url="${rej.approve_url}" data-respondent-name="${escapeHtml(r.name)}" style="font-size: 0.68rem;" title="Setujui (ACC) Penolakan & Nonaktifkan Sampel">
                            <i class="bi bi-check2-circle me-0.5"></i> ACC
                        </button>
                        <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-1 btn-reject-proposal" data-reject-url="${rej.reject_url}" data-respondent-name="${escapeHtml(r.name)}" style="font-size: 0.68rem;" title="Tolak Pengajuan (Minta Kunjungan Ulang)">
                            <i class="bi bi-arrow-repeat me-0.5"></i> Ulang
                        </button>
                    </div>
                `;
            } else if (rej && rej.status === 'approved') {
                if (rej.replacement_name) {
                    actionHtml = `
                        <div class="d-flex align-items-center justify-content-end gap-1 flex-wrap">
                            <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-0.5 btn-preview-pdf" data-preview-url="${rej.preview_url}" data-download-url="${rej.download_url}" data-title="Surat Penolakan (Disetujui) - ${escapeHtml(r.name)}" style="font-size: 0.67rem;">
                                <i class="bi bi-file-earmark-pdf me-0.5"></i> PDF
                            </button>
                            <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-2 py-0.5" style="font-size: 0.67rem;" title="Digantikan oleh: ${escapeHtml(rej.replacement_name)}">
                                <i class="bi bi-arrow-left-right me-0.5"></i> Ada Pengganti
                            </span>
                        </div>
                    `;
                } else {
                    actionHtml = `
                        <div class="d-flex align-items-center justify-content-end gap-1 flex-wrap">
                            <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-0.5 btn-preview-pdf" data-preview-url="${rej.preview_url}" data-download-url="${rej.download_url}" data-title="Surat Penolakan (Disetujui) - ${escapeHtml(r.name)}" style="font-size: 0.67rem;">
                                <i class="bi bi-file-earmark-pdf me-0.5"></i> PDF
                            </button>
                            <button type="button" class="btn btn-xs btn-primary rounded-pill px-2.5 py-1 btn-add-replacement fw-semibold" data-replacement-url="${rej.replacement_url}" data-old-name="${escapeHtml(r.name)}" data-district="${escapeHtml(r.district || '')}" style="font-size: 0.68rem;">
                                <i class="bi bi-person-plus-fill me-0.5"></i> + Pengganti
                            </button>
                        </div>
                    `;
                }
            } else if (r.has_bast) {
                actionHtml = `
                    <div class="text-end">
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-0.5" style="font-size: 0.67rem;">
                            <i class="bi bi-file-earmark-check-fill me-0.5"></i> BAST: ${escapeHtml(r.bast_number || 'Tersedia')}
                        </span>
                    </div>
                `;
            } else {
                actionHtml = `<div class="text-end text-muted" style="font-size: 0.72rem;">-</div>`;
            }

            html += `
                <tr class="${rowClass}" id="respondent-row-${r.id}">
                    <td class="text-center text-muted fw-bold" style="font-size: 0.75rem;">${idx + 1}</td>
                    <td>
                        <div class="fw-bold text-dark" style="font-size: 0.84rem;">${escapeHtml(r.name)}</div>
                        <div class="text-muted d-flex align-items-center gap-1.5 flex-wrap" style="font-size: 0.72rem;">
                            <span class="badge bg-light text-secondary border rounded-pill px-1.5 py-0.2">${escapeHtml(r.respondent_status || 'KRT')}</span>
                            ${r.phone ? `<span><i class="bi bi-telephone text-secondary me-0.5"></i>${escapeHtml(r.phone)}</span>` : ''}
                        </div>
                    </td>
                    <td>
                        <div class="text-dark text-truncate" style="max-width: 220px; font-size: 0.78rem;" title="${escapeHtml(r.address || '')}">
                            ${escapeHtml(r.address || '-')}
                        </div>
                        <div class="text-muted" style="font-size: 0.7rem;">
                            <i class="bi bi-geo-alt-fill text-danger me-0.5"></i>${escapeHtml(r.district || '-')}
                        </div>
                    </td>
                    <td class="text-center">
                        <span class="fw-semibold font-monospace text-dark d-block" style="font-size: 0.8rem;">
                            ${escapeHtml(r.input_date || '-')}
                        </span>
                        <span class="text-muted" style="font-size: 0.65rem;">Tgl Pelaksanaan</span>
                    </td>
                    <td class="text-center">
                        ${r.status_badge}
                    </td>
                    <td class="text-end pe-3">
                        ${actionHtml}
                    </td>
                </tr>
            `;
        });

        modalTableBody.innerHTML = html;

        // Auto-scroll ke highlight respondent jika ada
        if (highlightRespondentId) {
            setTimeout(() => {
                const targetRow = document.getElementById('respondent-row-' + highlightRespondentId);
                if (targetRow) {
                    targetRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }, 300);
        }

        attachRespondentActionListeners();
    }

    // Filter dan search lokal di dalam modal
    function filterModalRespondents() {
        const query = (modalSearchInput ? modalSearchInput.value : '').toLowerCase().trim();
        const statusVal = modalStatusFilter ? modalStatusFilter.value : '';

        const filtered = currentOfficerRespondents.filter(r => {
            let matchesQuery = true;
            if (query) {
                const nameMatch = (r.name || '').toLowerCase().includes(query);
                const headMatch = (r.family_head_name || '').toLowerCase().includes(query);
                const addrMatch = (r.address || '').toLowerCase().includes(query);
                const distMatch = (r.district || '').toLowerCase().includes(query);
                matchesQuery = nameMatch || headMatch || addrMatch || distMatch;
            }

            let matchesStatus = true;
            if (statusVal) {
                matchesStatus = (r.status_key === statusVal);
            }

            return matchesQuery && matchesStatus;
        });

        renderRespondentsTable(filtered);
    }

    if (modalSearchInput) modalSearchInput.addEventListener('input', filterModalRespondents);
    if (modalStatusFilter) modalStatusFilter.addEventListener('change', filterModalRespondents);

    // ==============================================================
    // 3. EVENT LISTENERS UNTUK AKSI PENOLAKAN
    // ==============================================================
    function attachRespondentActionListeners() {
        // Tombol Preview PDF
        document.querySelectorAll('.btn-preview-pdf').forEach(btn => {
            btn.addEventListener('click', function () {
                const previewUrl = this.dataset.previewUrl;
                const downloadUrl = this.dataset.downloadUrl;
                const title = this.dataset.title;

                const pdfIframe = document.getElementById('rejectionPdfIframe');
                const titleEl = document.getElementById('previewPdfTitle');
                const downloadBtn = document.getElementById('previewPdfDownloadBtn');
                const newTabBtn = document.getElementById('previewPdfNewTabBtn');

                if (titleEl) titleEl.textContent = title;
                if (downloadBtn) downloadBtn.href = downloadUrl;
                if (newTabBtn) newTabBtn.href = previewUrl;
                if (pdfIframe) pdfIframe.src = previewUrl;

                const previewModal = new bootstrap.Modal(document.getElementById('previewRejectionPdfModal'));
                previewModal.show();
            });
        });

        // Tombol ACC Penolakan
        document.querySelectorAll('.btn-acc-rejection').forEach(btn => {
            btn.addEventListener('click', function () {
                const approveUrl = this.dataset.approveUrl;
                const respondentName = this.dataset.respondentName;

                const form = document.getElementById('accRejectionForm');
                const nameEl = document.getElementById('accRespondentName');

                if (form) form.action = approveUrl;
                if (nameEl) nameEl.textContent = respondentName;

                const accModal = new bootstrap.Modal(document.getElementById('accRejectionConfirmModal'));
                accModal.show();
            });
        });

        // Tombol Tolak Proposal (Kunjungan Ulang)
        document.querySelectorAll('.btn-reject-proposal').forEach(btn => {
            btn.addEventListener('click', function () {
                const rejectUrl = this.dataset.rejectUrl;
                const respondentName = this.dataset.respondentName;

                const form = document.getElementById('rejectProposalForm');
                const nameEl = document.getElementById('rejectProposalRespondentName');

                if (form) form.action = rejectUrl;
                if (nameEl) nameEl.textContent = respondentName;

                const rejectModal = new bootstrap.Modal(document.getElementById('rejectProposalConfirmModal'));
                rejectModal.show();
            });
        });

        // Tombol Tambah Sampel Pengganti
        document.querySelectorAll('.btn-add-replacement').forEach(btn => {
            btn.addEventListener('click', function () {
                const replacementUrl = this.dataset.replacementUrl;
                const oldName = this.dataset.oldName;
                const district = this.dataset.district;

                const form = document.getElementById('createReplacementForm');
                const oldNameEl = document.getElementById('replacementOldRespondentName');
                const districtInput = document.getElementById('replacementDistrict');

                if (form) form.action = replacementUrl;
                if (oldNameEl) oldNameEl.textContent = oldName;
                if (districtInput) districtInput.value = district || '';

                const repModal = new bootstrap.Modal(document.getElementById('createReplacementInModal'));
                repModal.show();
            });
        });
    }

    function escapeHtml(text) {
        if (!text) return '';
        return text
            .toString()
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }
});
</script>
@endpush
@endsection
