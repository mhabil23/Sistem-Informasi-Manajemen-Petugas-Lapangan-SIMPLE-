@extends('layouts.app')

@section('title', 'Data Responden Lapangan')
@section('page_title', 'Data Responden Lapangan')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('petugas.dashboard') }}">Petugas</a></li>
    <li class="breadcrumb-item active" aria-current="page">Data Responden</li>
@endsection

@push('styles')
<style>
    .bento-card {
        background: #FFFFFF;
        border-radius: 18px;
        border: 1px solid rgba(226, 232, 240, 0.85);
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.03);
    }
    .bento-stat-card {
        background: #FFFFFF;
        border-radius: 16px;
        border: 1px solid rgba(226, 232, 240, 0.85);
        padding: 1.1rem 1.25rem;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.02);
        display: flex;
        align-items: center;
        gap: 1rem;
    }
    .bento-stat-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
        flex-shrink: 0;
    }
    .btn-bps-orange {
        background-color: #F37021;
        border-color: #F37021;
        color: #ffffff;
        font-weight: 600;
        border-radius: 10px;
        padding: 0.45rem 1rem;
        font-size: 0.82rem;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        transition: all 0.2s ease;
    }
    .btn-bps-orange:hover {
        background-color: #d95d12;
        border-color: #d95d12;
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(243, 112, 33, 0.25);
    }
    .bento-table {
        table-layout: fixed;
        width: 100%;
        margin-bottom: 0;
        font-size: 0.82rem;
    }
    @media (min-width: 768px) and (max-width: 1279.98px) {
        .bento-table {
            min-width: 800px;
        }
    }
    .bento-table thead th {
        background-color: #F8FAFC;
        color: #475569;
        font-weight: 700;
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 0.75rem 0.85rem;
        border-bottom: 1px solid #E2E8F0;
        vertical-align: middle;
        white-space: nowrap;
    }
    .bento-table tbody td {
        padding: 0.75rem 0.85rem;
        vertical-align: middle;
        border-bottom: 1px solid #F1F5F9;
    }
    .bento-table tbody tr:hover td {
        background-color: #F8FAFC;
    }
    .bento-action-btn {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
        padding: 0;
        transition: all 0.15s ease;
    }
    .bento-action-btn:hover {
        transform: translateY(-1px);
    }
</style>
@endpush

@section('content')
@php
    $isPeriodOpen = isset($currentPeriod) && $currentPeriod && $currentPeriod->isOpen();
    $periodStatusMsg = isset($currentPeriod) && $currentPeriod ? $currentPeriod->status_message : 'Periode pengisian telah ditutup';
    $periodStatus = isset($currentPeriod) && $currentPeriod ? $currentPeriod->currentStatus() : 'closed';
@endphp

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm mb-4" role="alert">
        <i class="bi bi-check-circle-fill me-1 text-success"></i> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-1 text-danger"></i> {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<!-- Status Periode Pengisian SPKRT (Req 3, 4, 5, 6, 8) -->
<div class="mb-4">
    @if($periodStatus === 'active')
        <div class="p-3 rounded-4 shadow-sm border border-success-subtle bg-white d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 p-2 text-white text-center" style="background: #16A34A; width: 44px; height: 44px; display: flex; align-items: center; justify-content: center;">
                    <i class="bi bi-calendar-check-fill fs-5"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2 mb-0.5">
                        <span class="badge bg-success text-white px-2.5 py-1 rounded-pill" style="font-size: 0.72rem;">
                            <i class="bi bi-check-circle-fill me-1"></i> {{ $periodStatusMsg }}
                        </span>
                        <span class="fw-bold text-dark small">{{ $currentPeriod->activity_name }}</span>
                    </div>
                    <div class="text-muted" style="font-size: 0.76rem;">
                        Jadwal: {{ $currentPeriod->start_date->format('d M Y') }} s.d. {{ $currentPeriod->end_date->format('d M Y') }}
                        &bull; <span class="text-success fw-bold">Pengisian Dibuka</span>
                    </div>
                </div>
            </div>
            <div class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1.5 small">
                <i class="bi bi-unlock-fill me-1"></i> Pengisian Dibuka
            </div>
        </div>
    @elseif($periodStatus === 'not_started')
        <div class="p-3 rounded-4 shadow-sm border border-warning-subtle bg-white d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 p-2 text-dark text-center" style="background: #FEF3C7; width: 44px; height: 44px; display: flex; align-items: center; justify-content: center;">
                    <i class="bi bi-hourglass-split fs-5 text-warning-emphasis"></i>
                </div>
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-0.5">
                        <span class="badge bg-warning text-dark px-2.5 py-1 rounded-pill" style="font-size: 0.72rem;">
                            <i class="bi bi-clock-history me-1"></i> {{ $periodStatusMsg }}
                        </span>
                        <span class="fw-bold text-dark small">{{ $currentPeriod->activity_name }}</span>
                    </div>
                    <div class="text-muted" style="font-size: 0.76rem;">
                        Pengisian baru dibuka pada tanggal <strong>{{ $currentPeriod->start_date->format('d M Y') }}</strong> s.d. {{ $currentPeriod->end_date->format('d M Y') }}.
                    </div>
                </div>
            </div>
            <div class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-3 py-1.5 small">
                <i class="bi bi-lock-fill me-1"></i> Formulir Terkunci
            </div>
        </div>
    @else
        <div class="p-3 rounded-4 shadow-sm border border-danger-subtle bg-white d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 p-2 text-white text-center" style="background: #DC2626; width: 44px; height: 44px; display: flex; align-items: center; justify-content: center;">
                    <i class="bi bi-lock-fill fs-5"></i>
                </div>
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-0.5">
                        <span class="badge bg-danger text-white px-2.5 py-1 rounded-pill" style="font-size: 0.72rem;">
                            <i class="bi bi-x-circle-fill me-1"></i> {{ $periodStatusMsg }}
                        </span>
                        @if(isset($currentPeriod) && $currentPeriod)
                            <span class="fw-bold text-dark small">{{ $currentPeriod->activity_name }}</span>
                        @endif
                    </div>
                    <div class="text-muted" style="font-size: 0.76rem;">
                        @if(isset($currentPeriod) && $currentPeriod)
                            Batas waktu pengisian telah berakhir pada <strong>{{ $currentPeriod->end_date->format('d M Y') }}</strong> atau dinonaktifkan Admin.
                        @else
                            Belum ada periode pengisian SPKRT yang aktif. Silakan hubungi Administrator.
                        @endif
                    </div>
                </div>
            </div>
            <div class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1.5 small">
                <i class="bi bi-lock-fill me-1"></i> Formulir Terkunci
            </div>
        </div>
    @endif
</div>
<!-- Header -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1 d-flex align-items-center gap-2">
            <i class="bi bi-houses text-primary"></i> Data Sampel Ruta (Responden)
        </h3>
        <p class="text-muted small mb-0">Daftar sampel rumah tangga (ruta) resmi yang dialokasikan oleh Administrator BPS. Lakukan verifikasi dan terbitkan Berita Acara Serah Terima (BAST).</p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('petugas.basts.respondents.index') }}" class="btn-bps-orange shadow-sm">
            <i class="bi bi-file-earmark-check-fill"></i> Menu Tanda Terima Responden
        </a>
    </div>
</div>

<!-- Stat Cards -->
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">
        <div class="bento-stat-card">
            <div class="bento-stat-icon" style="background: #EFF6FF; color: #005BAC;">
                <i class="bi bi-bullseye"></i>
            </div>
            <div>
                <div class="text-muted small fw-semibold" style="font-size: 0.76rem;">TARGET KUOTA</div>
                <div class="fw-bold text-primary" style="font-size: 1.4rem;">{{ number_format($targetQuota ?? 120) }}</div>
                <div class="text-muted small" style="font-size: 0.72rem;">Alokasi responden Anda</div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6">
        <div class="bento-stat-card">
            <div class="bento-stat-icon" style="background: #F0FDF4; color: #16A34A;">
                <i class="bi bi-people-fill"></i>
            </div>
            <div>
                <div class="text-muted small fw-semibold" style="font-size: 0.76rem;">RESPONDEN TERDATA</div>
                <div class="fw-bold text-success" style="font-size: 1.4rem;">{{ number_format($totalMyRespondents) }}</div>
                <div class="text-muted small" style="font-size: 0.72rem;">Telah tercatat di sistem</div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6">
        <div class="bento-stat-card">
            <div class="bento-stat-icon" style="background: #FFFBEB; color: #D97706;">
                <i class="bi bi-hourglass-split"></i>
            </div>
            <div>
                <div class="text-muted small fw-semibold" style="font-size: 0.76rem;">SISA TARGET</div>
                <div class="fw-bold text-warning" style="font-size: 1.4rem;">{{ number_format($remainingTarget ?? max(0, ($targetQuota ?? 120) - $totalMyRespondents)) }}</div>
                <div class="text-muted small" style="font-size: 0.72rem;">Belum diverifikasi</div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6">
        <div class="bento-stat-card">
            <div class="bento-stat-icon" style="background: #FAF5FF; color: #7C3AED;">
                <i class="bi bi-file-earmark-check-fill"></i>
            </div>
            <div>
                <div class="text-muted small fw-semibold" style="font-size: 0.76rem;">BAST TERBIT</div>
                <div class="fw-bold" style="font-size: 1.4rem; color: #7C3AED;">{{ number_format($withBastCount) }}</div>
                <div class="text-muted small" style="font-size: 0.72rem;">Berita acara sah</div>
            </div>
        </div>
    </div>
</div>

<!-- Filter Bar & Status Tabs -->
<div class="bento-card mb-4 p-3">
    <!-- Status Filter Pills -->
    <div class="d-flex flex-wrap gap-2 mb-3 pb-2 border-bottom">
        <a href="{{ route('petugas.respondents.index', array_merge(request()->except('progress_status', 'page'), [])) }}" 
           class="btn btn-sm {{ !request('progress_status') ? 'btn-dark' : 'btn-outline-secondary' }} rounded-pill px-3 py-1 font-monospace" style="font-size: 0.78rem;">
            Semua ({{ $totalMyRespondents }})
        </a>
        <a href="{{ route('petugas.respondents.index', array_merge(request()->except('progress_status', 'page'), ['progress_status' => 'belum_didata'])) }}" 
           class="btn btn-sm {{ request('progress_status') === 'belum_didata' ? 'btn-secondary text-white' : 'btn-outline-secondary' }} rounded-pill px-3 py-1" style="font-size: 0.78rem;">
            <i class="bi bi-clock me-1"></i> Belum Didata ({{ $totalBelumDidata }})
        </a>
        <a href="{{ route('petugas.respondents.index', array_merge(request()->except('progress_status', 'page'), ['progress_status' => 'sedang_didata'])) }}" 
           class="btn btn-sm {{ request('progress_status') === 'sedang_didata' ? 'btn-warning text-dark' : 'btn-outline-warning text-dark' }} rounded-pill px-3 py-1" style="font-size: 0.78rem;">
            <i class="bi bi-hourglass-split me-1"></i> Sedang Didata ({{ $totalSedangDidata }})
        </a>
        <a href="{{ route('petugas.respondents.index', array_merge(request()->except('progress_status', 'page'), ['progress_status' => 'selesai'])) }}" 
           class="btn btn-sm {{ request('progress_status') === 'selesai' ? 'btn-success text-white' : 'btn-outline-success' }} rounded-pill px-3 py-1" style="font-size: 0.78rem;">
            <i class="bi bi-check-circle me-1"></i> Selesai Didata ({{ $totalSelesai }})
        </a>
    </div>

    <form method="GET" action="{{ route('petugas.respondents.index') }}" class="row g-2 align-items-center">
        @if(request('progress_status'))
            <input type="hidden" name="progress_status" value="{{ request('progress_status') }}">
        @endif
        <div class="col-lg-6 col-md-5">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white border-end-0 text-muted">
                    <i class="bi bi-search"></i>
                </span>
                <input type="text" 
                       name="search" 
                       class="form-control border-start-0 ps-0" 
                       placeholder="Cari nama responden, instansi, alamat, nomor HP..." 
                       value="{{ request('search') }}">
            </div>
        </div>
        <div class="col-lg-4 col-md-4">
            <select name="assignment_id" class="form-select form-select-sm">
                <option value="">-- Pilih Kegiatan Lapangan --</option>
                @foreach($myAssignments as $asgn)
                    <option value="{{ $asgn->id }}" {{ request('assignment_id') == $asgn->id ? 'selected' : '' }}>
                        {{ $asgn->title }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-lg-2 col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-sm btn-primary rounded-pill w-100 fw-semibold">
                <i class="bi bi-filter me-1"></i> Filter
            </button>
            @if(request('search') || request('assignment_id') || request('progress_status'))
                <a href="{{ route('petugas.respondents.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill" title="Reset Filter">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            @endif
        </div>
    </form>
</div>

<!-- Table Card -->
<div class="bento-card mb-4 overflow-hidden">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 px-md-4 py-3 border-bottom bg-white">
        <div class="d-flex align-items-center gap-2">
            <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 32px; height: 32px; background: #FFF4ED; color: #F37021;">
                <i class="bi bi-people-fill"></i>
            </div>
            <h5 class="fw-bold text-dark mb-0" style="font-size: 0.95rem;">
                Daftar Responden Lapangan ({{ $respondents->total() }})
            </h5>
        </div>
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1 font-monospace" style="font-size: 0.72rem;">
            Halaman {{ $respondents->currentPage() }} dari {{ $respondents->lastPage() ?: 1 }}
        </span>
    </div>

    <!-- MODE DESKTOP & TABLET: Tabel Data Anti-Geser -->
    <div class="d-none d-md-block table-responsive">
        <table class="table bento-table align-middle">
            <thead>
                <tr>
                    <th style="width: 25%;">Kepala Keluarga &amp; Responden</th>
                    <th style="width: 17%;">Instansi / Lembaga</th>
                    <th style="width: 22%;">Alamat</th>
                    <th style="width: 14%;">Kegiatan</th>
                    <th style="width: 10%; text-align: center;">Status BAST</th>
                    <th style="width: 12%; text-align: right;" class="pe-3">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($respondents as $resp)
                    <tr>
                        <td>
                            <div class="fw-bold text-dark text-truncate">{{ $resp->family_head_name ?? $resp->name }}</div>
                            <div class="small my-1 d-flex flex-wrap gap-1 align-items-center">
                                <span class="badge bg-light text-dark border" style="font-size: 0.68rem;">
                                    <i class="bi bi-person text-primary me-0.5"></i> {{ $resp->informant_name ?? $resp->name }}
                                </span>
                                <span class="badge bg-secondary-subtle text-secondary border" style="font-size: 0.68rem;">
                                    {{ $resp->respondent_status ?? 'KRT' }}
                                </span>
                            </div>
                            <small class="text-muted" style="font-size: 0.72rem;">
                                <i class="bi bi-telephone me-1"></i> {{ $resp->phone ?? '-' }}
                            </small>
                        </td>
                        <td>
                            <span class="badge bg-light text-primary border text-truncate d-inline-block" style="max-width: 100%; font-size: 0.72rem;">
                                {{ $resp->agency }}
                            </span>
                        </td>
                        <td>
                            <div class="small text-secondary text-truncate" title="{{ $resp->address }}" style="font-size: 0.75rem;">
                                <i class="bi bi-geo-alt-fill text-danger me-1"></i> {{ $resp->address }}
                            </div>
                        </td>
                        <td>
                            <span class="small fw-semibold text-dark text-truncate d-block" style="font-size: 0.75rem;" title="{{ $resp->assignment ? $resp->assignment->title : '-' }}">
                                {{ $resp->assignment ? $resp->assignment->title : '-' }}
                            </span>
                            <span class="text-muted" style="font-size: 0.68rem;">
                                {{ $resp->input_date->format('d/m/Y') }}
                            </span>
                        </td>
                        <td class="text-center">
                            <div class="d-flex flex-column align-items-center gap-1">
                                @if(!$resp->is_active || ($resp->latestRejection && $resp->latestRejection->status === 'approved'))
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 0.68rem;" title="{{ $resp->inactive_notes ?: 'Penolakan disetujui Admin' }}">
                                        <i class="bi bi-x-circle me-1"></i>Nonaktif (Menolak)
                                    </span>
                                @elseif($resp->latestRejection && $resp->latestRejection->status === 'pending')
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 0.68rem;" title="Menunggu verifikasi Admin">
                                        <i class="bi bi-hourglass-split me-1"></i>Pending ACC
                                    </span>
                                @else
                                    {!! $resp->progress_status_badge !!}
                                @endif

                                @if($resp->basts->isNotEmpty())
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-0.5" style="font-size: 0.65rem;">
                                        <i class="bi bi-file-earmark-check-fill me-0.5"></i> {{ $resp->basts->count() }} BAST
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td class="text-end pe-3">
                            <div class="d-inline-flex gap-1.5 align-items-center">
                                <!-- Verifikasi / Edit Data Lapangan -->
                                <button type="button" 
                                        class="btn btn-outline-warning bento-action-btn" 
                                        title="Verifikasi / Update Lapangan" 
                                        data-bs-toggle="tooltip"
                                        onclick="openEditMyRespondentModal({{ json_encode($resp) }})">
                                    <i class="bi bi-pencil-square"></i>
                                </button>

                                @if($resp->latestRejection)
                                    <!-- Shortcut Unduh / Preview Surat Penolakan PDF -->
                                    <a href="{{ route('petugas.respondents.rejections.preview', $resp->latestRejection) }}" 
                                       target="_blank"
                                       class="btn btn-outline-danger bento-action-btn" 
                                       title="Lihat PDF Surat Pernyataan Menolak" 
                                       data-bs-toggle="tooltip">
                                        <i class="bi bi-file-earmark-pdf"></i>
                                    </a>
                                @elseif($resp->is_active)
                                    <!-- Tombol Laporkan Responden Menolak (Alur B) -->
                                    <button type="button" 
                                            class="btn btn-outline-danger bento-action-btn" 
                                            title="Laporkan Responden Menolak (Pernyataan + TTD)" 
                                            data-bs-toggle="tooltip"
                                            onclick="openRejectRespondentModal({{ json_encode($resp) }})">
                                        <i class="bi bi-person-x"></i>
                                    </button>
                                @endif

                                @if($resp->is_active)
                                    <!-- Shortcut Tanda Terima Responden -->
                                    <a href="{{ route('petugas.basts.respondents.index') }}" 
                                       class="btn btn-outline-success bento-action-btn" 
                                       title="Buka / Terbitkan Tanda Terima" 
                                       data-bs-toggle="tooltip">
                                        <i class="bi bi-file-earmark-check"></i>
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-people display-6 text-secondary opacity-50 mb-2 d-block"></i>
                            <div class="fw-semibold">
                                @if(request('search') || request('assignment_id'))
                                    Tidak ditemukan data sampel responden yang sesuai filter.
                                @else
                                    Belum ada sampel rumah tangga (ruta) yang dialokasikan untuk Anda.
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- MODE MOBILE / HP: Daftar Kartu Responsif Cepat -->
    <div class="d-block d-md-none p-3">
        @forelse($respondents as $resp)
            <div class="bento-card p-3 mb-3 border">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <h6 class="fw-bold text-dark mb-1" style="font-size: 0.92rem;">{{ $resp->family_head_name ?? $resp->name }}</h6>
                        <div class="small text-muted mb-1 d-flex flex-wrap gap-1">
                            <span class="badge bg-light text-dark border" style="font-size: 0.68rem;">
                                <i class="bi bi-person text-primary me-0.5"></i> {{ $resp->informant_name ?? $resp->name }}
                            </span>
                            <span class="badge bg-secondary-subtle text-secondary border" style="font-size: 0.68rem;">
                                {{ $resp->respondent_status ?? 'KRT' }}
                            </span>
                        </div>
                        <span class="badge bg-light text-primary border" style="font-size: 0.68rem;">
                            <i class="bi bi-building me-1"></i> {{ $resp->agency }}
                        </span>
                    </div>
                    <div class="d-flex gap-1.5">
                        <button type="button" 
                                class="btn btn-sm btn-outline-warning bento-action-btn" 
                                title="Edit Data Responden" 
                                onclick="openEditMyRespondentModal({{ json_encode($resp) }})">
                            <i class="bi bi-pencil-square"></i>
                        </button>
                        @if($resp->phone)
                            <a href="tel:{{ $resp->phone }}" class="btn btn-sm btn-outline-success bento-action-btn" title="Telepon">
                                <i class="bi bi-telephone"></i>
                            </a>
                        @endif
                    </div>
                </div>

                <div class="small text-secondary mb-2.5" style="font-size: 0.78rem;">
                    @if($resp->phone)
                        <div class="mb-1">
                            <i class="bi bi-telephone text-muted me-1.5"></i>
                            <span>{{ $resp->phone }}</span>
                        </div>
                    @endif
                    <div class="mb-1">
                        <i class="bi bi-geo-alt-fill text-danger me-1.5"></i>
                        <span>{{ $resp->address }}</span>
                    </div>
                    @if($resp->assignment)
                        <div class="mb-1 text-truncate">
                            <i class="bi bi-briefcase text-primary me-1.5"></i>
                            <span class="fw-semibold text-dark">{{ $resp->assignment->title }}</span>
                        </div>
                    @endif
                </div>

                <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                    <span class="text-muted small" style="font-size: 0.72rem;">
                        <i class="bi bi-calendar me-1"></i> {{ $resp->input_date->format('d/m/Y') }}
                    </span>
                    <div class="d-flex align-items-center gap-1.5 flex-wrap">
                        @if(!$resp->is_active || ($resp->latestRejection && $resp->latestRejection->status === 'approved'))
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2.5 py-0.5 fw-semibold" style="font-size: 0.68rem;" title="{{ $resp->inactive_notes ?: 'Penolakan disetujui Admin' }}">
                                <i class="bi bi-x-circle me-1"></i>Nonaktif (Menolak)
                            </span>
                        @elseif($resp->latestRejection && $resp->latestRejection->status === 'pending')
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-2 py-0.5 fw-semibold" style="font-size: 0.68rem;" title="Menunggu verifikasi Admin">
                                <i class="bi bi-hourglass-split me-1"></i>Pending ACC
                            </span>
                        @else
                            {!! $resp->progress_status_badge !!}
                        @endif

                        @if($resp->latestRejection)
                            <a href="{{ route('petugas.respondents.rejections.preview', $resp->latestRejection) }}" target="_blank" class="btn btn-xs btn-outline-danger rounded-pill px-2 py-0.5" style="font-size: 0.68rem;">
                                <i class="bi bi-file-earmark-pdf me-0.5"></i> PDF Penolakan
                            </a>
                        @elseif($resp->is_active)
                            <button type="button" class="btn btn-xs btn-outline-danger rounded-pill px-2 py-0.5" style="font-size: 0.68rem;" onclick="openRejectRespondentModal({{ json_encode($resp) }})">
                                <i class="bi bi-person-x me-0.5"></i> Menolak
                            </button>
                        @endif
                        @if($resp->basts->isNotEmpty())
                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-0.5 fw-bold" style="font-size: 0.68rem;">
                                <i class="bi bi-check2-circle me-1"></i> {{ $resp->basts->count() }} BAST
                            </span>
                        @elseif($resp->is_active)
                            <a href="{{ route('petugas.basts.respondents.index') }}" class="btn btn-xs btn-outline-primary rounded-pill px-2 py-0.5" style="font-size: 0.68rem;">
                                <i class="bi bi-file-earmark-plus me-0.5"></i> BAST
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center py-4 text-muted">
                <i class="bi bi-people display-6 text-secondary opacity-50 mb-2 d-block"></i>
                <div class="fw-semibold small">
                    @if(request('search') || request('assignment_id'))
                        Tidak ada sampel responden sesuai filter.
                    @else
                        Belum ada sampel rumah tangga (ruta) yang dialokasikan untuk Anda.
                    @endif
                </div>
            </div>
        @endforelse
    </div>

    @if($respondents->hasPages())
        <div class="bg-white border-top p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="small text-muted" style="font-size: 0.78rem;">
                Menampilkan {{ $respondents->firstItem() }} sampai {{ $respondents->lastItem() }} dari {{ $respondents->total() }} responden
            </div>
            <div>
                {{ $respondents->links('pagination::bootstrap-5') }}
            </div>
        </div>
    @endif
</div>

<!-- ==============================================================
     MODAL EDIT RESPONDEN (PETUGAS)
     ============================================================== -->
<div class="modal fade" id="editMyRespondentModal" tabindex="-1" aria-labelledby="editMyRespondentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow" style="border-radius: 18px; overflow: hidden;">
            <div class="modal-header bg-light border-bottom py-2.5 px-3">
                <h6 class="modal-title fw-bold" id="editMyRespondentModalLabel">
                    <i class="bi bi-pencil-square text-warning me-1.5"></i> Edit / Verifikasi Data Responden
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editMyRespondentForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-3.5">
                    <!-- Baris 1: Nama KRT & No HP -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label class="form-label small fw-semibold text-secondary" style="font-size: 0.78rem;">
                                <i class="bi bi-house-door text-primary me-1"></i> NAMA KEPALA KELUARGA (KRT) <span class="text-danger">*</span>
                            </label>
                            <input type="text" id="my_edit_name" name="name" class="form-control" style="font-size: 0.85rem;" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold text-secondary" style="font-size: 0.78rem;">
                                <i class="bi bi-telephone text-muted me-1"></i> NOMOR HP / WHATSAPP
                            </label>
                            <input type="text" id="my_edit_phone" name="phone" class="form-control" style="font-size: 0.85rem;">
                        </div>
                    </div>

                    <!-- Baris 2: Nama Pemberi Informasi & Status Hubungan -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label small fw-semibold text-secondary mb-0" style="font-size: 0.78rem;">
                                    <i class="bi bi-person-check text-success me-1"></i> NAMA PEMBERI INFORMASI <span class="text-danger">*</span>
                                </label>
                                <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 rounded-pill" style="font-size: 0.7rem;" onclick="copyHeadNameToInformant('my_edit_name', 'my_edit_informant_name', 'my_edit_status')">
                                    <i class="bi bi-copy me-1"></i> Sama dg KRT
                                </button>
                            </div>
                            <input type="text" id="my_edit_informant_name" name="informant_name" class="form-control" style="font-size: 0.85rem;" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold text-secondary" style="font-size: 0.78rem;">
                                <i class="bi bi-people text-primary me-1"></i> STATUS RESPONDEN / HUBUNGAN <span class="text-danger">*</span>
                            </label>
                            <select id="my_edit_status" name="respondent_status" class="form-select" style="font-size: 0.85rem;" required>
                                <option value="Kepala Keluarga (KRT)">Kepala Keluarga (KRT)</option>
                                <option value="Istri / Suami (Pasangan)">Istri / Suami (Pasangan)</option>
                                <option value="Anak Kandung">Anak Kandung</option>
                                <option value="Famili Lain / ART">Famili Lain / ART</option>
                                <option value="Pengelola / Perwakilan Usaha">Pengelola / Perwakilan Usaha</option>
                                <option value="Lainnya">Lainnya</option>
                            </select>
                        </div>
                    </div>

                    <!-- Baris 3: Instansi & Penugasan -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary" style="font-size: 0.78rem;">
                                <i class="bi bi-building text-muted me-1"></i> INSTANSI / ASAL LEMBAGA <span class="text-danger">*</span>
                            </label>
                            <input type="text" id="my_edit_agency" name="agency" class="form-control" style="font-size: 0.85rem;" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary" style="font-size: 0.78rem;">
                                <i class="bi bi-briefcase text-muted me-1"></i> KEGIATAN PENUGASAN
                            </label>
                            <select id="my_edit_assignment" name="assignment_id" class="form-select" style="font-size: 0.85rem;">
                                <option value="">-- Pilih Kegiatan --</option>
                                @foreach($myAssignments as $item)
                                    <option value="{{ $item->id }}">{{ $item->title }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Baris 4: Alamat Lengkap -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary" style="font-size: 0.78rem;">
                            <i class="bi bi-geo-alt-fill text-danger me-1"></i> ALAMAT LENGKAP <span class="text-danger">*</span>
                        </label>
                        <textarea id="my_edit_address" name="address" class="form-control" rows="2" style="font-size: 0.85rem;" required></textarea>
                    </div>

                    <!-- Baris 5: Tujuan Kegiatan & Tanggal Input -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold text-secondary" style="font-size: 0.78rem;">TUJUAN KEGIATAN <span class="text-danger">*</span></label>
                            <input type="text" id="my_edit_purpose" name="purpose" class="form-control" style="font-size: 0.85rem;" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-secondary" style="font-size: 0.78rem;">TANGGAL INPUT <span class="text-danger">*</span></label>
                            <input type="date" id="my_edit_date" name="input_date" class="form-control" style="font-size: 0.85rem;" required>
                        </div>
                    </div>

                    <!-- Baris 6: Status Pendataan Lapangan -->
                    <div class="pt-3 border-top">
                        <label class="form-label small fw-bold text-dark" style="font-size: 0.78rem;">
                            <i class="bi bi-clock-history text-primary me-1"></i> STATUS PENDATAAN LAPANGAN
                        </label>
                        <select id="my_edit_progress_status" name="progress_status" class="form-select" style="font-size: 0.85rem;">
                            <option value="belum_didata">⏳ Belum Didata (Belum Dikunjungi / Default)</option>
                            <option value="sedang_didata">🔄 Sedang Didata (Kunjungan Tertunda / Proses Pencacahan)</option>
                            <option value="selesai" id="opt_selesai_disabled" disabled>✅ Selesai Didata (Ditetapkan via Dokumen BAST)</option>
                        </select>
                        <div class="form-text text-muted" style="font-size: 0.72rem;">
                            Pilih <strong>Sedang Didata</strong> jika responden sudah ditemui namun wawancara tertunda atau perlu janji temu ulang.
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top py-2 px-3">
                    <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal" style="font-size: 0.82rem;">Batal</button>
                    <button type="submit" class="btn-bps-orange rounded-pill px-4">
                        <i class="bi bi-check2-circle"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==============================================================
     MODAL SURAT PERNYATAAN PENOLAKAN RESPONDEN (PETUGAS - ALUR B)
     ============================================================== -->
<div class="modal fade" id="rejectRespondentModal" tabindex="-1" aria-labelledby="rejectRespondentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow" style="border-radius: 20px; overflow: hidden;">
            <div class="modal-header border-bottom py-3 px-4 bg-light">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-3 p-1.5 text-white d-flex align-items-center justify-content-center bg-danger" style="width: 34px; height: 34px;">
                        <i class="bi bi-file-earmark-x-fill fs-5"></i>
                    </div>
                    <div>
                        <h6 class="modal-title fw-bold text-dark mb-0" id="rejectRespondentModalLabel">
                            Surat Pernyataan Penolakan Responden (BPS)
                        </h6>
                        <span class="text-muted" style="font-size: 0.72rem;">Dokumen resmi penolakan sensus/survei &amp; tanda tangan digital</span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="rejectRespondentForm" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <!-- Info Responden -->
                    <div class="alert alert-light border rounded-3 p-3 mb-3" style="font-size: 0.8rem;">
                        <div class="row g-2">
                            <div class="col-sm-6">
                                <span class="text-muted small d-block">Kepala Keluarga (KRT):</span>
                                <strong class="text-dark" id="rej_resp_name">-</strong>
                            </div>
                            <div class="col-sm-6">
                                <span class="text-muted small d-block">Kegiatan Sensus / Survei:</span>
                                <strong class="text-dark" id="rej_resp_assignment">-</strong>
                            </div>
                            <div class="col-12 mt-1">
                                <span class="text-muted small d-block">Alamat / Wilayah:</span>
                                <span class="text-secondary" id="rej_resp_address">-</span>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark mb-1">
                                TANGGAL PENOLAKAN LAPANGAN <span class="text-danger">*</span>
                            </label>
                            <input type="date" name="rejection_date" class="form-control" value="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark mb-1">
                                ALASAN PENOLAKAN <span class="text-danger">*</span>
                            </label>
                            <select name="reason" class="form-select" required>
                                <option value="Menolak Memberikan Keterangan" selected>Menolak Memberikan Keterangan / Informasi Apapun</option>
                                <option value="Menolak Dikunjungi">Menolak Menerima Kunjungan Petugas Lapangan</option>
                                <option value="Tidak Bersedia Menandatangani Kuesioner">Tidak Bersedia Mengisi / Menandatangani Dokumen Sensus</option>
                                <option value="Pindah Domisili Tanpa Info">Responden Pindah Domisili Keluar Wilayah Tugas</option>
                                <option value="Lainnya">Alasan Khusus Lainnya</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark mb-1">URAIAN KRONOLOGI PENOLAKAN LAPANGAN</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Tuliskan kronologi penolakan secara jelas (misal: Pada kunjungan kedua tgl 2 Januari, responden menyatakan tidak bersedia karena sibuk panen...)"></textarea>
                    </div>

                    <!-- Pilihan Penandatangan -->
                    <div class="p-3 rounded-3 border bg-light mb-3">
                        <label class="form-label small fw-bold text-dark mb-2">
                            <i class="bi bi-pen-fill text-primary me-1"></i> METODE PENANDATANGANAN PERNYATAAN <span class="text-danger">*</span>
                        </label>
                        <div class="d-flex flex-wrap gap-3 mb-2">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="signer_type" id="signer_resp" value="respondent" checked onchange="toggleSignerType('respondent')">
                                <label class="form-check-label small fw-semibold text-dark" for="signer_resp">
                                    Responden Menandatangani Langsung di Layar
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="signer_type" id="signer_wit" value="witness" onchange="toggleSignerType('witness')">
                                <label class="form-check-label small fw-semibold text-danger" for="signer_wit">
                                    Responden Menolak TTD (Ditandatangani Saksi Aparat RT/Kadus)
                                </label>
                            </div>
                        </div>

                        <!-- Field Saksi jika responden menolak TTD -->
                        <div id="witness_fields_group" class="row g-2 mt-2 pt-2 border-top" style="display: none;">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-secondary mb-1">NAMA LENGKAP APARAT / SAKSI <span class="text-danger">*</span></label>
                                <input type="text" name="witness_name" id="rej_witness_name" class="form-control form-control-sm" placeholder="Contoh: Suwandi (Ketua RT 02)">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-secondary mb-1">JABATAN / HUBUNGAN SAKSI</label>
                                <input type="text" name="witness_position" id="rej_witness_position" class="form-control form-control-sm" placeholder="Contoh: Ketua RT 02 / Tokoh Masyarakat">
                            </div>
                        </div>
                    </div>

                    <!-- Canvas Tanda Tangan Digital -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1.5">
                            <label class="form-label small fw-bold text-dark mb-0">
                                <i class="bi bi-vector-pen text-primary me-1"></i> TANDA TANGAN DIGITAL DI LAYAR (KANVAS TTD) <span class="text-danger">*</span>
                            </label>
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0.5 px-2 rounded-pill" style="font-size: 0.72rem;" onclick="clearRejectCanvas()">
                                <i class="bi bi-arrow-counterclockwise me-1"></i> Hapus / Ulangi TTD
                            </button>
                        </div>
                        <div class="border rounded-3 bg-white p-1" style="box-shadow: inset 0 2px 4px rgba(0,0,0,0.04);">
                            <canvas id="rejectSignatureCanvas" height="150" style="width: 100%; border-radius: 8px; cursor: crosshair; touch-action: none; background: #FAFBFD; border: 1px dashed #CBD5E1;"></canvas>
                        </div>
                        <input type="hidden" name="signature_data" id="reject_signature_data">
                        <div class="form-text small mt-1" style="font-size: 0.72rem;">
                            <i class="bi bi-info-circle me-1"></i> Responden atau saksi membubuhkan tanda tangan langsung menggunakan jari di layar sentuh HP.
                        </div>
                    </div>

                    <div class="alert alert-info border-0 rounded-3 p-2.5 mb-0" style="font-size: 0.74rem;">
                        <i class="bi bi-shield-check text-primary me-1"></i> Setelah formulir ini dikirim, sistem akan meng-generate berkas PDF resmi dan mengirimkannya ke Administrator BPS untuk diverifikasi dan di-ACC.
                    </div>
                </div>
                <div class="modal-footer bg-light border-top py-2.5 px-4 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3 py-1.5" data-bs-dismiss="modal" style="font-size: 0.82rem;">Batal</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-3.5 py-1.5 fw-bold" style="font-size: 0.82rem;">
                        <i class="bi bi-send-check-fill me-1"></i> Kirim Surat Pernyataan Menolak
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function copyHeadNameToInformant(headInputId, informantInputId, statusSelectId) {
        const headVal = document.getElementById(headInputId).value;
        if (headVal) {
            document.getElementById(informantInputId).value = headVal;
            const statusSelect = document.getElementById(statusSelectId);
            if (statusSelect) {
                statusSelect.value = 'Kepala Keluarga (KRT)';
            }
        }
    }

    function openEditMyRespondentModal(resp) {
        document.getElementById('editMyRespondentForm').action = '/petugas/respondents/' + resp.id;
        document.getElementById('my_edit_name').value = resp.family_head_name || resp.name || '';
        document.getElementById('my_edit_informant_name').value = resp.informant_name || resp.name || '';
        document.getElementById('my_edit_status').value = resp.respondent_status || 'Kepala Keluarga (KRT)';
        document.getElementById('my_edit_phone').value = resp.phone || '';
        document.getElementById('my_edit_agency').value = resp.agency || '';
        document.getElementById('my_edit_assignment').value = resp.assignment_id || '';
        document.getElementById('my_edit_address').value = resp.address || '';
        document.getElementById('my_edit_purpose').value = resp.purpose || '';
        document.getElementById('my_edit_date').value = resp.input_date ? resp.input_date.substring(0, 10) : '';

        const progStatus = resp.progress_status || 'belum_didata';
        const progSelect = document.getElementById('my_edit_progress_status');
        if (progSelect) {
            const optSelesai = document.getElementById('opt_selesai_disabled');
            if (optSelesai) {
                optSelesai.disabled = (progStatus !== 'selesai');
            }
            progSelect.value = progStatus;
        }

        const modal = new bootstrap.Modal(document.getElementById('editMyRespondentModal'));
        modal.show();
    }

    // Modal & Canvas Logic for Responden Menolak (Alur B)
    let rejectCanvas = null;
    let rejectCtx = null;
    let isDrawingReject = false;
    let hasDrawnReject = false;

    function initRejectCanvas() {
        rejectCanvas = document.getElementById('rejectSignatureCanvas');
        if (!rejectCanvas) return;
        rejectCtx = rejectCanvas.getContext('2d');

        function resizeCanvas() {
            const rect = rejectCanvas.getBoundingClientRect();
            if (rect.width > 0 && rect.width !== rejectCanvas.width) {
                const temp = rejectCanvas.toDataURL();
                rejectCanvas.width = rect.width;
                rejectCanvas.height = 150;
                rejectCtx.lineWidth = 2.5;
                rejectCtx.lineCap = 'round';
                rejectCtx.strokeStyle = '#0d2142';
                if (hasDrawnReject) {
                    const img = new Image();
                    img.onload = () => rejectCtx.drawImage(img, 0, 0);
                    img.src = temp;
                }
            } else {
                rejectCtx.lineWidth = 2.5;
                rejectCtx.lineCap = 'round';
                rejectCtx.strokeStyle = '#0d2142';
            }
        }

        setTimeout(resizeCanvas, 300);

        function getCoords(e) {
            const rect = rejectCanvas.getBoundingClientRect();
            const clientX = e.touches ? e.touches[0].clientX : e.clientX;
            const clientY = e.touches ? e.touches[0].clientY : e.clientY;
            return {
                x: clientX - rect.left,
                y: clientY - rect.top
            };
        }

        function start(e) {
            isDrawingReject = true;
            hasDrawnReject = true;
            const pos = getCoords(e);
            rejectCtx.beginPath();
            rejectCtx.moveTo(pos.x, pos.y);
            if (e.cancelable && e.type.startsWith('touch')) e.preventDefault();
        }

        function draw(e) {
            if (!isDrawingReject) return;
            const pos = getCoords(e);
            rejectCtx.lineTo(pos.x, pos.y);
            rejectCtx.stroke();
            if (e.cancelable && e.type.startsWith('touch')) e.preventDefault();
        }

        function stop() {
            if (!isDrawingReject) return;
            isDrawingReject = false;
            rejectCtx.closePath();
            const input = document.getElementById('reject_signature_data');
            if (input && hasDrawnReject) {
                input.value = rejectCanvas.toDataURL('image/png');
            }
        }

        rejectCanvas.addEventListener('mousedown', start);
        rejectCanvas.addEventListener('mousemove', draw);
        rejectCanvas.addEventListener('mouseup', stop);
        rejectCanvas.addEventListener('mouseleave', stop);

        rejectCanvas.addEventListener('touchstart', start, { passive: false });
        rejectCanvas.addEventListener('touchmove', draw, { passive: false });
        rejectCanvas.addEventListener('touchend', stop);
    }

    function clearRejectCanvas() {
        if (rejectCanvas && rejectCtx) {
            rejectCtx.clearRect(0, 0, rejectCanvas.width, rejectCanvas.height);
            hasDrawnReject = false;
            const input = document.getElementById('reject_signature_data');
            if (input) input.value = '';
        }
    }

    function toggleSignerType(type) {
        const witnessGroup = document.getElementById('witness_fields_group');
        const witnessInput = document.getElementById('rej_witness_name');
        if (witnessGroup) {
            witnessGroup.style.display = type === 'witness' ? 'flex' : 'none';
        }
        if (witnessInput) {
            witnessInput.required = type === 'witness';
        }
    }

    function openRejectRespondentModal(resp) {
        document.getElementById('rejectRespondentForm').action = '/petugas/respondents/' + resp.id + '/reject';
        document.getElementById('rej_resp_name').innerText = resp.family_head_name || resp.name || '-';
        document.getElementById('rej_resp_assignment').innerText = resp.assignment ? resp.assignment.title : '-';
        document.getElementById('rej_resp_address').innerText = (resp.address || '-') + (resp.district ? ' (' + resp.district + ')' : '');

        clearRejectCanvas();
        toggleSignerType('respondent');
        const radioResp = document.getElementById('signer_resp');
        if (radioResp) radioResp.checked = true;

        const modalEl = document.getElementById('rejectRespondentModal');
        const modal = new bootstrap.Modal(modalEl);
        modal.show();

        modalEl.addEventListener('shown.bs.modal', function () {
            initRejectCanvas();
        }, { once: true });
    }
</script>
@endpush
