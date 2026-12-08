@extends('layouts.app')

@section('title', 'Detail Jadwal & Rincian Jatah Lapangan')
@section('page_title', 'Detail Jadwal Kegiatan')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="text-decoration-none">Admin</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.schedules.index') }}" class="text-decoration-none">Jadwal Kegiatan</a></li>
    <li class="breadcrumb-item active" aria-current="page">Detail &amp; Rincian Jatah</li>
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

/* Stat Box Clean */
.bento-stat-box {
    background: #F8FAFC;
    border-radius: 16px;
    border: 1px solid #E2E8F0;
    padding: 1.1rem 1.25rem;
    transition: all 0.2s ease;
}
.bento-stat-box:hover {
    background: #FFFFFF;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
    border-color: #CBD5E1;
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

.table-sketch {
    border-collapse: separate;
    border-spacing: 0;
    border-radius: 14px;
    overflow: hidden;
}
.table-sketch th {
    background: #F8FAFC;
    color: #475569;
    font-weight: 700;
    font-size: 0.8rem;
    padding: 0.85rem 1rem;
    border-bottom: 2px solid #E2E8F0;
}
.table-sketch td {
    padding: 1rem;
    vertical-align: middle;
    border-bottom: 1px solid #F1F5F9;
}

/* Bento Table Card (No Horizontal Scroll / Anti-Geser) */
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
    overflow: hidden;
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
    padding: 0.75rem 0.5rem;
    border-bottom: 1px solid #E2E8F0;
    white-space: normal;
    line-height: 1.25;
    vertical-align: middle;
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
.bento-action-btn.btn-duplicate {
    color: #0284C7;
}
.bento-action-btn.btn-duplicate:hover {
    background: #E0F2FE;
    border-color: #BAE6FD;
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
    width: 34px;
    height: 34px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 0.85rem;
    background: #EFF6FF;
    color: #005BAC;
    border: 1px solid rgba(0, 91, 172, 0.2);
    flex-shrink: 0;
}

/* Mode Selection Cards */
.mode-select-card {
    border: 2px solid #E2E8F0;
    border-radius: 14px;
    padding: 0.9rem 1rem;
    cursor: pointer;
    background: #FFFFFF;
    transition: all 0.2s ease;
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    height: 100%;
}
.mode-select-card:hover {
    border-color: #CBD5E1;
    background: #F8FAFC;
    transform: translateY(-1px);
}
.mode-select-card.active-amber {
    border-color: #F59E0B !important;
    background: #FFFBEB !important;
    box-shadow: 0 4px 14px rgba(245, 158, 11, 0.12);
}
.mode-select-card.active-purple {
    border-color: #7C3AED !important;
    background: #FAF5FF !important;
    box-shadow: 0 4px 14px rgba(124, 58, 237, 0.12);
}

/* Organik Item List */
.organik-item-card {
    border: 1.5px solid #F1F5F9;
    background: #FFFFFF;
    border-radius: 12px;
    padding: 0.65rem 0.85rem;
    margin-bottom: 0.5rem;
    cursor: pointer;
    transition: all 0.18s ease;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.organik-item-card:hover {
    border-color: #CBD5E1;
    background: #F8FAFC;
    transform: translateX(2px);
}
.organik-item-card.selected {
    border-color: #A78BFA !important;
    background: #F5F3FF !important;
    box-shadow: 0 2px 8px rgba(124, 58, 237, 0.08);
}

.organik-avatar-circle {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 0.88rem;
    background: #F3E8FF;
    color: #7E22CE;
    border: 1px solid rgba(126, 34, 206, 0.2);
    flex-shrink: 0;
}

.organik-list-container {
    max-height: 270px;
    overflow-y: auto;
    padding-right: 4px;
}
.organik-list-container::-webkit-scrollbar {
    width: 6px;
}
.organik-list-container::-webkit-scrollbar-track {
    background: #F1F5F9;
    border-radius: 10px;
}
.organik-list-container::-webkit-scrollbar-thumb {
    background: #CBD5E1;
    border-radius: 10px;
}
.organik-list-container::-webkit-scrollbar-thumb:hover {
    background: #94A3B8;
}
</style>
@endpush

@section('content')
<!-- Back Button & Header -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <a href="{{ route('admin.schedules.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-1 mb-2 d-inline-flex align-items-center gap-1.5" style="font-size: 0.78rem;">
            <i class="bi bi-arrow-left"></i> Kembali ke Jadwal Kegiatan
        </a>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <h4 class="fw-bold text-dark mb-0" style="letter-spacing: -0.015em;">{{ $schedule->title }}</h4>
            @if($schedule->status === 'scheduled')
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 0.72rem;">
                    Terjadwal
                </span>
            @elseif($schedule->status === 'in_progress')
                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 0.72rem;">
                    Sedang Berlangsung
                </span>
            @elseif($schedule->status === 'completed')
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 0.72rem;">
                    Selesai
                </span>
            @else
                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 0.72rem;">
                    Dibatalkan
                </span>
            @endif
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        @if(auth()->user()->isAdmin())
            <button type="button" class="btn btn-outline-primary rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5 shadow-sm" style="font-size: 0.82rem;" data-bs-toggle="modal" data-bs-target="#addScheduleOfficerModal">
                <i class="bi bi-person-plus-fill"></i> + Tambah Petugas ke Jadwal
            </button>
            <button type="button" class="btn btn-warning rounded-pill px-3.5 py-1.5 text-dark fw-semibold d-inline-flex align-items-center gap-1.5 shadow-sm" style="font-size: 0.82rem;" data-bs-toggle="modal" data-bs-target="#editScheduleModal">
                <i class="bi bi-pencil-square"></i> Edit Header Jadwal &amp; Lokasi
            </button>
            <form method="POST" action="{{ route('admin.schedules.destroy', $schedule) }}" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus jadwal agenda ini?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center gap-1" style="font-size: 0.82rem;">
                    <i class="bi bi-trash3"></i> Hapus
                </button>
            </form>
        @endif
    </div>
</div>

<!-- ==============================================================
     SECTION: TABEL MANAJEMEN PETUGAS JADWAL & ALOKASI JATAH
     ============================================================== -->
<div class="bento-table-card mb-4">
    <div class="bento-table-header">
        <div class="d-flex align-items-center gap-2">
            <div class="rounded-3 p-1.5 text-white d-flex align-items-center justify-content-center" style="background: #2563EB; width: 34px; height: 34px;">
                <i class="bi bi-people-fill"></i>
            </div>
            <div>
                <h6 class="fw-bold text-dark mb-0">Daftar Petugas &amp; Alokasi Jatah Lapangan</h6>
                @php
                    $orderedScheduleOfficers = $schedule->scheduleOfficers
                        ->groupBy('user_id')
                        ->flatten(1)
                        ->values();
                    $uniqueOfficerCount = $orderedScheduleOfficers->unique('user_id')->count();
                    $totalAllocationRows = $orderedScheduleOfficers->count();
                    $organikCount = $orderedScheduleOfficers->unique('user_id')->where('member_type', 'organik')->count();
                    $mitraCount = $orderedScheduleOfficers->unique('user_id')->where('member_type', 'mitra')->count();
                    $zeroCount = $orderedScheduleOfficers->filter->isZeroQuota()->count();
                    $userAllocationTotals = $orderedScheduleOfficers->countBy('user_id');
                    $userAllocationRunning = [];
                @endphp
                <div class="d-flex flex-wrap align-items-center gap-1.5 mt-0.5">
                    <span class="text-muted" style="font-size: 0.72rem;">
                        @if($totalAllocationRows > $uniqueOfficerCount)
                            Total {{ $uniqueOfficerCount }} petugas ({{ $totalAllocationRows }} baris alokasi) pada agenda ini
                        @else
                            Total {{ $totalAllocationRows }} petugas dialokasikan pada agenda ini
                        @endif
                    </span>
                    <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-2 py-0.5 fw-semibold" style="font-size: 0.64rem;">
                        {{ $organikCount }} Pegawai Organik &bull; {{ $mitraCount }} Mitra
                    </span>
                    @if($zeroCount > 0)
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-2 py-0.5 fw-semibold" style="font-size: 0.64rem;">
                            {{ $zeroCount }} Alokasi Dinolkan (Batal Turun)
                        </span>
                    @endif
                </div>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            @if(auth()->user()->isAdmin())
                <a href="{{ route('admin.schedules.officers.export', $schedule) }}" class="btn btn-sm btn-success rounded-pill px-3 py-1.5 shadow-sm d-inline-flex align-items-center gap-1.5 fw-semibold" style="font-size: 0.78rem;">
                    <i class="bi bi-file-earmark-excel-fill"></i> Download Excel
                </a>
                <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 py-1.5 shadow-sm d-inline-flex align-items-center gap-1.5 fw-semibold" data-bs-toggle="modal" data-bs-target="#uploadScheduleOfficersModal" style="font-size: 0.78rem;">
                    <i class="bi bi-upload"></i> Upload Excel
                </button>
                <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 py-1.5 shadow-sm d-inline-flex align-items-center gap-1.5 fw-semibold" data-bs-toggle="modal" data-bs-target="#addScheduleOfficerModal" style="font-size: 0.78rem;">
                    <i class="bi bi-person-plus-fill"></i> + Tambah Petugas
                </button>
            @endif
        </div>
    </div>

    <div class="bento-table-container-fixed" style="overflow-x: auto;">
        <table class="table bento-table-fixed align-middle mb-0">
            <thead>
                <tr>
                    <th style="width: 4%;" class="text-center">No.</th>
                    <th style="width: 20%;"><i class="bi bi-person-badge me-1 text-primary"></i> Petugas Lapangan</th>
                    <th style="width: 11%;" class="text-center"><i class="bi bi-diagram-3 me-1 text-muted"></i> Role</th>
                    <th style="width: 8%;" class="text-center"><i class="bi bi-bullseye text-primary me-1"></i> Jumlah Sampel</th>
                    <th style="width: 11%;" class="text-center"><i class="bi bi-tag text-info me-1"></i> Satuan Sampel</th>
                    <th style="width: 8%;" class="text-center"><i class="bi bi-briefcase text-success me-1"></i> Jumlah Perjadin</th>
                    <th style="width: 11%;" class="text-center"><i class="bi bi-clock-history text-success me-1"></i> Satuan Perjadin</th>
                    <th style="width: 16%;" class="text-center"><i class="bi bi-geo-alt-fill text-danger me-1"></i> Lokasi Tujuan Perjalanan</th>
                    <th style="width: 11%;" class="text-end pe-3">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orderedScheduleOfficers as $idx => $officer)
                    @php
                        $userAllocationRunning[$officer->user_id] = ($userAllocationRunning[$officer->user_id] ?? 0) + 1;
                        $allocNumber = $userAllocationRunning[$officer->user_id];
                        $hasDuplicateRows = ($userAllocationTotals[$officer->user_id] ?? 1) > 1;
                        $assignmentOfficer = $officer->resolveMatchingAssignmentOfficer($schedule);
                        $isAssignmentInactive = $assignmentOfficer && !$assignmentOfficer->is_active;
                        $isInactive = $isAssignmentInactive || !$officer->is_active;
                        $roleCode = strtoupper($assignmentOfficer->activity_role ?? ($officer->activity_role ?: ($officer->user->field_role ?? 'PPL')));
                        $destLoc = (string) ($officer->resolvedDestinationLocation($schedule, $assignmentOfficer) ?? '');
                    @endphp
                    <tr class="{{ $officer->isZeroQuota() ? 'table-light' : ($isInactive ? 'opacity-75 bg-light' : '') }}">
                        <td class="text-center text-muted fw-semibold">{{ $idx + 1 }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="user-avatar-circle">
                                    {{ substr($officer->user->name ?? 'P', 0, 1) }}
                                </div>
                                <div class="overflow-hidden">
                                    <div class="fw-bold text-dark text-truncate d-flex align-items-center gap-1" style="font-size: 0.82rem;" title="{{ $officer->user->name ?? '-' }}">
                                        <span class="text-truncate">{{ $officer->user->name ?? '-' }}</span>
                                        @if($hasDuplicateRows)
                                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle rounded-pill px-1.5 py-0 flex-shrink-0" style="font-size: 0.6rem;">
                                                Perjadin #{{ $allocNumber }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-muted text-truncate d-flex align-items-center gap-1.5 flex-wrap" style="font-size: 0.7rem;">
                                        <span>NIP/ID: {{ $officer->user->nip ?: ($officer->user->nik ?: ($officer->user->username ?: '-')) }}</span>
                                        <span>&bull;</span>
                                        @if($officer->isOrganik())
                                            <span class="text-purple fw-semibold" style="color: #7E22CE;"><i class="bi bi-building"></i> Organik</span>
                                        @else
                                            <span class="text-secondary"><i class="bi bi-person-workspace"></i> Mitra</span>
                                        @endif
                                    </div>
                                    @if($officer->execution_date)
                                        <div class="text-primary fw-semibold mt-0.5 text-truncate" style="font-size: 0.68rem;">
                                            <i class="bi bi-calendar2-check me-1"></i>Tgl Lapangan: {{ $officer->execution_date->translatedFormat('d M Y') }}
                                        </div>
                                    @endif
                                    @if($officer->st_number || $officer->st_document_link)
                                        <div class="text-muted mt-0.5 text-truncate d-flex align-items-center gap-1 flex-wrap" style="font-size: 0.67rem;">
                                            @if($officer->st_number)
                                                <span class="text-truncate" title="Surat Tugas: {{ $officer->st_number }}{{ $officer->st_date ? ' (' . $officer->st_date->translatedFormat('d M Y') . ')' : '' }}{{ $officer->st_subject ? ' • ' . $officer->st_subject : '' }}">
                                                    <i class="bi bi-file-earmark-text text-primary me-0.5"></i>ST: {{ $officer->st_number }}
                                                </span>
                                            @endif
                                            @if($officer->st_document_link && preg_match('/^https?:\/\//i', trim($officer->st_document_link)))
                                                <a href="{{ trim($officer->st_document_link) }}" target="_blank" rel="noopener noreferrer" class="text-primary text-decoration-none fw-semibold" title="Buka Link Dokumen Surat Tugas">
                                                    <i class="bi bi-box-arrow-up-right"></i>
                                                </a>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="text-center">
                            @if(str_contains($roleCode, 'PML'))
                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle rounded-pill px-2.5 py-1 fw-bold" style="font-size: 0.72rem;">
                                    PML
                                </span>
                            @elseif(str_contains($roleCode, 'PPL'))
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1 fw-bold" style="font-size: 0.72rem;">
                                    PPL
                                </span>
                            @elseif(str_contains($roleCode, 'PCL'))
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-2.5 py-1 fw-bold" style="font-size: 0.72rem;">
                                    PCL
                                </span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-2.5 py-1 fw-bold" style="font-size: 0.72rem;">
                                    {{ $roleCode }}
                                </span>
                            @endif

                            @if($isInactive)
                                <div class="mt-0.5">
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-1.5 py-0.2" style="font-size: 0.62rem;" title="Petugas nonaktif di Kegiatan & Tugas (Read-only)">
                                        Nonaktif
                                    </span>
                                </div>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($officer->isZeroQuota() || (int)$officer->sample_quota === 0)
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-0.5 fw-bold" style="font-size: 0.72rem;">
                                    <i class="bi bi-dash-circle me-0.5"></i> 0
                                </span>
                            @else
                                <span class="fw-bold text-primary fs-6">{{ $officer->sample_quota }}</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 0.74rem;">
                                {{ $officer->sample_unit ?? 'Rumah Tangga' }}
                            </span>
                        </td>
                        <td class="text-center">
                            @if($officer->isZeroQuota() || (int)$officer->perjadin_quota === 0)
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-0.5 fw-bold" style="font-size: 0.72rem;">
                                    <i class="bi bi-dash-circle me-0.5"></i> 0
                                </span>
                            @else
                                <span class="fw-bold text-success fs-6">{{ $officer->perjadin_quota }}</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @php
                                $unitDisplay = strtoupper($officer->perjadin_unit ?? 'OK');
                                $translokAmt = $officer->resolvedTransportCost($schedule);
                                $dailyAmt = $officer->resolvedDailyAllowance($schedule);
                            @endphp
                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1 fw-bold" style="font-size: 0.74rem;" title="{{ $unitDisplay === 'OP' ? 'OP (>8 Jam dalam kota)' : 'OK (≤8 Jam dalam kota)' }}">
                                {{ $unitDisplay }}
                            </span>
                            @if($translokAmt !== null || ($unitDisplay === 'OP' && $dailyAmt !== null))
                                <div class="text-muted mt-1 lh-sm" style="font-size: 0.65rem;">
                                    @if($translokAmt !== null)
                                        <div>Translok: Rp {{ number_format($translokAmt, 0, ',', '.') }}</div>
                                    @endif
                                    @if($unitDisplay === 'OP' && $dailyAmt !== null)
                                        <div>Harian: Rp {{ number_format($dailyAmt, 0, ',', '.') }}</div>
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($destLoc !== '')
                                <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle rounded-pill px-2.5 py-1 fw-semibold text-truncate d-inline-block" style="font-size: 0.72rem; max-width: 100%;" title="{{ $destLoc }}">
                                    <i class="bi bi-geo-alt-fill me-1 text-danger"></i>{{ $destLoc }}
                                </span>
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                        <td class="text-end pe-3">
                            @if(auth()->user()->isAdmin())
                                <div class="d-inline-flex gap-1 align-items-center justify-content-end">
                                    <!-- Edit Jatah -->
                                    <button type="button" 
                                            class="bento-action-btn btn-edit" 
                                            title="Edit / Nol-kan Jatah Petugas" 
                                            data-bs-toggle="tooltip"
                                            onclick="openEditOfficerQuotaModal({{ json_encode($officer) }}, '{{ addslashes($officer->user->name ?? '') }}', '{{ addslashes($destLoc) }}')">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>

                                    <!-- Duplikat Jatah Perjadin -->
                                    <form method="POST" action="{{ route('admin.schedules.officers.duplicate', [$schedule, $officer]) }}" class="d-inline" onsubmit="return confirm('Duplikat baris alokasi perjadin untuk {{ addslashes($officer->user->name ?? '') }}?');">
                                        @csrf
                                        <button type="submit"
                                                class="bento-action-btn btn-duplicate"
                                                title="Duplikat Alokasi Perjadin"
                                                data-bs-toggle="tooltip">
                                            <i class="bi bi-copy"></i>
                                        </button>
                                    </form>

                                    <!-- Hapus dari Jadwal -->
                                    <form method="POST" action="{{ route('admin.schedules.officers.destroy', [$schedule, $officer]) }}" class="d-inline" onsubmit="return confirm('Hapus petugas {{ addslashes($officer->user->name ?? '') }} dari jadwal ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" 
                                                class="bento-action-btn btn-delete" 
                                                title="Hapus Petugas dari Jadwal" 
                                                data-bs-toggle="tooltip">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </form>
                                </div>
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center py-5 text-muted">
                            <div class="d-inline-flex p-3 rounded-circle bg-light text-secondary mb-2">
                                <i class="bi bi-people fs-1 opacity-50"></i>
                            </div>
                            <div class="fw-semibold text-dark">Belum ada alokasi petugas pada jadwal ini.</div>
                            <div class="small text-muted">Klik tombol "+ Tambah Petugas" di atas untuk menambahkan PPL, PML, atau Pegawai Organik.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- ==============================================================
     SECTION 3: INFORMASI PELAKSANAAN AGENDA & KEGIATAN INDUK
     ============================================================== -->
<div class="row g-3">
    <!-- Informasi Detail Agenda & Waktu -->
    <div class="col-lg-6">
        <div class="bento-card-clean p-4 h-100">
            <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-3 p-1.5 text-white d-flex align-items-center justify-content-center" style="background: #F37021; width: 34px; height: 34px;">
                        <i class="bi bi-calendar-event"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold text-dark mb-0">Informasi Pelaksanaan Agenda</h6>
                        <span class="text-muted" style="font-size: 0.72rem;">Waktu pelaksanaan, rute perjalanan, dan catatan</span>
                    </div>
                </div>
                @if($schedule->status === 'scheduled')
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1 fw-bold" style="font-size: 0.74rem;">
                        <i class="bi bi-clock me-1"></i> Terjadwal
                    </span>
                @elseif($schedule->status === 'in_progress')
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-3 py-1 fw-bold" style="font-size: 0.74rem;">
                        <i class="bi bi-play-circle-fill me-1"></i> Sedang Berlangsung
                    </span>
                @elseif($schedule->status === 'completed')
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 fw-bold" style="font-size: 0.74rem;">
                        <i class="bi bi-check-circle-fill me-1"></i> Selesai
                    </span>
                @else
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 py-1 fw-bold" style="font-size: 0.74rem;">
                        <i class="bi bi-x-circle me-1"></i> Dibatalkan
                    </span>
                @endif
            </div>

            <div class="mb-3">
                <label class="small text-muted mb-0.5 fw-semibold" style="font-size: 0.72rem;">NAMA AGENDA / JADWAL:</label>
                <div class="fw-bold text-dark fs-6">{{ $schedule->title }}</div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-sm-6">
                    <label class="small text-muted mb-0.5 fw-semibold" style="font-size: 0.72rem;">WAKTU MULAI:</label>
                    <div class="fw-bold text-dark small d-flex align-items-center gap-1.5">
                        <i class="bi bi-calendar-check text-primary"></i>
                        <span>{{ $schedule->start_time->translatedFormat('d F Y, H:i') }} WIB</span>
                    </div>
                </div>
                <div class="col-sm-6">
                    <label class="small text-muted mb-0.5 fw-semibold" style="font-size: 0.72rem;">WAKTU SELESAI:</label>
                    <div class="fw-bold text-dark small d-flex align-items-center gap-1.5">
                        <i class="bi bi-clock-history text-secondary"></i>
                        <span>{{ $schedule->end_time->translatedFormat('d F Y, H:i') }} WIB</span>
                    </div>
                </div>
            </div>

            <!-- Lokasi Asal Perjalanan -->
            <div class="mb-3">
                <label class="small text-muted mb-1.5 fw-semibold" style="font-size: 0.72rem;">
                    <i class="bi bi-geo-alt text-primary me-1"></i> LOKASI AWAL / ASAL PERJALANAN:
                </label>
                <div class="p-3 bg-light rounded-3 border">
                    <div class="fw-bold text-dark small text-truncate" title="{{ $schedule->origin_location ?: 'Kantor BPS Kabupaten Kolaka Utara' }}">
                        {{ $schedule->origin_location ?: 'Kantor BPS Kabupaten Kolaka Utara' }}
                    </div>
                </div>
            </div>

            <div class="mb-0">
                <label class="small text-muted mb-0.5 fw-semibold" style="font-size: 0.72rem;">CATATAN / PERLENGKAPAN LAPANGAN:</label>
                <div class="p-3 bg-light rounded-3 border small text-secondary">
                    @if($schedule->notes)
                        {{ $schedule->notes }}
                    @else
                        <span class="fst-italic text-muted">Tidak ada catatan atau instruksi khusus untuk agenda ini.</span>
                    @endif
                </div>
            </div>

            @php
                $detailBasisDipa = trim((string) ($schedule->basis_dipa ?: ($schedule->assignment?->basis_dipa ?? '')));
                $detailBasisSk = trim((string) ($schedule->formattedSkBasisText() ?: ($schedule->assignment?->basis_st ?: ($schedule->assignment?->st_number ?? ''))));
                $detailSkLink = trim((string) ($schedule->sk_document_link ?? ''));
                $hasValidSkLink = $detailSkLink !== '' && preg_match('/^https?:\/\//i', $detailSkLink);
                $detailKodeMak = trim((string) ($schedule->kode_MAK ?? ''));
            @endphp
            @if($detailBasisDipa !== '' || $detailBasisSk !== '' || $schedule->sk_subject || $hasValidSkLink || $detailKodeMak !== '')
                <div class="mt-3 p-3 bg-white rounded-3 border small">
                    <div class="fw-semibold text-dark mb-1.5 d-flex align-items-center gap-1.5">
                        <i class="bi bi-card-checklist text-primary"></i>
                        <span>Dasar Pelaksanaan Kegiatan:</span>
                    </div>
                    <div class="text-muted mb-1">
                        DIPA: <strong class="text-dark">{{ $detailBasisDipa !== '' ? $detailBasisDipa : '-' }}</strong>
                    </div>
                    <div class="text-muted {{ ($schedule->sk_subject || $hasValidSkLink || $detailKodeMak !== '') ? 'mb-1' : 'mb-0' }}">
                        Surat Keputusan: <strong class="text-dark">{{ $detailBasisSk !== '' ? $detailBasisSk : '-' }}</strong>
                    </div>
                    @if($schedule->sk_subject)
                        <div class="text-muted {{ ($hasValidSkLink || $detailKodeMak !== '') ? 'mb-1' : 'mb-0' }}">
                            Perihal: <strong class="text-dark">{{ $schedule->sk_subject }}</strong>
                        </div>
                    @endif
                    @if($detailKodeMak !== '')
                        <div class="text-muted {{ $hasValidSkLink ? 'mb-1' : 'mb-0' }}">
                            Kode MAK: <strong class="text-dark font-monospace">{{ $detailKodeMak }}</strong>
                        </div>
                    @endif
                    @if($hasValidSkLink)
                        <div>
                            <a href="{{ $detailSkLink }}" target="_blank" rel="noopener noreferrer" class="fw-semibold text-primary text-decoration-none">
                                <i class="bi bi-box-arrow-up-right me-1"></i> Buka Link Surat Keputusan
                            </a>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <!-- Kegiatan Induk -->
    <div class="col-lg-6">
        <div class="bento-card-clean p-4 h-100">
            <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                <div class="rounded-3 p-1.5 text-white d-flex align-items-center justify-content-center" style="background: #16A34A; width: 34px; height: 34px;">
                    <i class="bi bi-briefcase-fill"></i>
                </div>
                <div>
                    <h6 class="fw-bold text-dark mb-0">Kegiatan Terkait (Induk Survei / Sensus)</h6>
                    <span class="text-muted" style="font-size: 0.72rem;">Sumber acuan penugasan dan dasar administrasi</span>
                </div>
            </div>

            <div class="p-3 bg-light rounded-3 border mb-3">
                <div class="d-flex justify-content-between align-items-center mb-1.5">
                    <label class="small text-muted mb-0 fw-semibold" style="font-size: 0.72rem;">JUDUL KEGIATAN:</label>
                    @if($schedule->assignment)
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill" style="font-size: 0.68rem;">
                            ID: #{{ $schedule->assignment->id }}
                        </span>
                    @endif
                </div>
                @if($schedule->assignment)
                    <div class="fw-bold text-dark fs-6 mb-1">
                        <a href="{{ route('admin.assignments.show', $schedule->assignment) }}" class="text-decoration-none text-dark hover-underline">
                            {{ $schedule->assignment->title }} <i class="bi bi-box-arrow-up-right ms-1 text-primary small"></i>
                        </a>
                    </div>
                    <div class="small text-muted d-flex align-items-center gap-2 flex-wrap" style="font-size: 0.74rem;">
                        <span><i class="bi bi-geo-alt me-1 text-danger"></i> {{ $schedule->assignment->location }}</span>
                        <span>&bull;</span>
                        <span><i class="bi bi-calendar3 me-1 text-primary"></i> {{ $schedule->assignment->start_date->translatedFormat('d M Y') }} - {{ $schedule->assignment->end_date->translatedFormat('d M Y') }}</span>
                    </div>
                @else
                    <div class="text-muted small fst-italic">
                        Tidak terikat dengan kegiatan spesifik (Jadwal koordinasi mandiri).
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

@if(auth()->user()->isAdmin())
<!-- ==============================================================
     MODAL EDIT JATAH PETUGAS (TERMASUK NOL-KAN JATAH)
     ============================================================== -->
<div class="modal fade" id="editOfficerQuotaModal" tabindex="-1" aria-labelledby="editOfficerQuotaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow" style="border-radius: 20px; overflow: hidden;">
            <div class="modal-header border-bottom py-3 px-4 bg-light">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-3 p-1.5 text-white d-flex align-items-center justify-content-center bg-warning" style="width: 32px; height: 32px;">
                        <i class="bi bi-pencil-square"></i>
                    </div>
                    <div>
                        <h6 class="modal-title fw-bold text-dark mb-0" id="editOfficerQuotaModalLabel">
                            Edit Alokasi Jatah Petugas
                        </h6>
                        <span class="small text-muted" id="editOfficerQuotaSub" style="font-size: 0.72rem;">Ubah atau nol-kan kuota sampel &amp; perjadin</span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editOfficerQuotaForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <!-- Banner Informasi Petugas -->
                    <div class="p-2.5 bg-light rounded-3 border mb-3 d-flex align-items-center justify-content-between">
                        <div>
                            <div class="small text-muted" style="font-size: 0.7rem;">NAMA PETUGAS:</div>
                            <div class="fw-bold text-dark" id="modalOfficerName">-</div>
                        </div>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill" id="modalOfficerRole">PPL</span>
                    </div>

                    <!-- Tanggal Pelaksanaan Lapangan -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary mb-1" for="officer_execution_date">
                            TGL PELAKSANAAN LAPANGAN
                        </label>
                        <input type="date" name="execution_date" id="officer_execution_date" class="form-control">
                        @if($schedule->start_time && $schedule->end_time)
                            <div class="form-text small" style="font-size: 0.72rem;">
                                Rentang agenda: {{ $schedule->start_time->translatedFormat('d M Y') }} s.d. {{ $schedule->end_time->translatedFormat('d M Y') }}.
                            </div>
                        @endif
                    </div>

                    <!-- Shortcut 1-Klik Nol-kan Jatah -->
                    <div class="alert alert-warning py-2.5 px-3 mb-3 rounded-3 border-warning border-opacity-50 d-flex align-items-center justify-content-between">
                        <div class="small text-dark">
                            <i class="bi bi-exclamation-triangle-fill text-warning me-1"></i>
                            Petugas / Organik batal turun ke lapangan?
                        </div>
                        <button type="button" class="btn btn-xs btn-outline-danger rounded-pill px-2.5 py-1 text-nowrap fw-semibold" style="font-size: 0.72rem;" onclick="setZeroQuota()">
                            <i class="bi bi-dash-circle me-1"></i> Nol-kan Jatah (0)
                        </button>
                    </div>

                    <!-- Input 4 Kolom Jatah Petugas -->
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold text-secondary mb-1">JUMLAH SAMPEL <span class="text-danger">*</span></label>
                            <input type="number" name="sample_quota" id="officer_sample_quota" class="form-control" min="0" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold text-secondary mb-1">SATUAN SAMPEL <span class="text-danger">*</span></label>
                            <select name="sample_unit" id="officer_sample_unit" class="form-select" required>
                                <option value="Rumah Tangga">Rumah Tangga</option>
                                <option value="Usaha">Usaha</option>
                                <option value="Keluarga">Keluarga</option>
                                <option value="Sensus">Sensus</option>
                                <option value="Blok Sensus">Blok Sensus</option>
                                <option value="SLS">SLS</option>
                                <option value="Responden">Responden</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold text-secondary mb-1">JUMLAH PERJADIN <span class="text-danger">*</span></label>
                            <input type="number" name="perjadin_quota" id="officer_perjadin_quota" class="form-control" min="0" max="1" step="1" required oninput="clampPerjadinQuotaInput(this); syncOfficerBasisRequired()" onchange="clampPerjadinQuotaInput(this); syncOfficerBasisRequired()">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold text-secondary mb-1">SATUAN PERJADIN <span class="text-danger">*</span></label>
                            <select name="perjadin_unit" id="officer_perjadin_unit" class="form-select" required onchange="syncPerjadinCostFields('officer', this.value)">
                                <option value="">-- Pilih Satuan --</option>
                                <option value="OK">OK (≤8 Jam dalam kota)</option>
                                <option value="OP">OP (>8 Jam dalam kota)</option>
                            </select>
                        </div>
                    </div>

                    @include('admin.schedules._perjadin_cost_fields', ['prefix' => 'officer', 'unit' => '', 'compact' => false])

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary mb-1">LOKASI TUJUAN PERJALANAN</label>
                        <input type="text" name="destination_location" id="officer_destination_location" class="form-control" maxlength="255" placeholder="Kosongkan untuk mengikuti lokasi jadwal / wilayah tugas kegiatan">
                        <div class="form-text small" style="font-size: 0.72rem;">
                            Jika dikosongkan, mengikuti wilayah tugas petugas pada Survei &amp; Sensus (<span id="modalOfficerResolvedDestHint" class="fw-semibold">{{ $schedule->destination_location ?: ($schedule->location ?: 'Wilayah Tugas') }}</span>).
                        </div>
                    </div>

                    <!-- Surat Tugas Petugas (berbeda dengan Surat Keputusan Agenda) -->
                    <div class="card border border-primary-subtle mb-0">
                        <div class="card-header bg-light py-2 px-3 fw-bold text-dark small d-flex justify-content-between align-items-center">
                            <span>
                                <i class="bi bi-file-earmark-text text-primary me-1"></i>
                                SURAT TUGAS PETUGAS (ST) <span class="text-danger officer-st-required-mark">*</span>
                            </span>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Masuk ke PDF Perjadin</span>
                        </div>
                        <div class="card-body p-3">
                            <div class="row g-3 mb-2">
                                <div class="col-md-7">
                                    <label class="form-label small fw-semibold text-secondary mb-1" for="officer_st_number">
                                        Nomor Surat Tugas <span class="text-danger officer-st-required-mark">*</span>
                                    </label>
                                    <input type="text" name="st_number" id="officer_st_number" class="form-control" maxlength="150" placeholder="Contoh: B-1812/74080/HM.300/2026" required>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label small fw-semibold text-secondary mb-1" for="officer_st_date">
                                        Tanggal Surat Tugas <span class="text-danger officer-st-required-mark">*</span>
                                    </label>
                                    <input type="date" name="st_date" id="officer_st_date" class="form-control" required>
                                </div>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold text-secondary mb-1" for="officer_st_subject">
                                    Perihal Surat Tugas <span class="text-danger officer-st-required-mark">*</span>
                                </label>
                                <textarea name="st_subject" id="officer_st_subject" class="form-control" rows="2" maxlength="1000" placeholder="Tuliskan perihal Surat Tugas perjalanan dinas..." required></textarea>
                            </div>
                            <div class="mb-0">
                                <label class="form-label small fw-semibold text-secondary mb-1" for="officer_st_document_link">
                                    Informasi Link Dokumen Surat Tugas
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white text-primary">
                                        <i class="bi bi-link-45deg"></i>
                                    </span>
                                    <input type="text" name="st_document_link" id="officer_st_document_link" class="form-control" maxlength="500" placeholder="https://drive.google.com/..." oninput="syncOfficerStLinkPreview()">
                                    <a id="officer_st_link_preview" href="#" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary d-none" title="Buka Dokumen Surat Tugas">
                                        <i class="bi bi-box-arrow-up-right"></i>
                                    </a>
                                </div>
                                <div class="form-text small" style="font-size: 0.72rem;">
                                    Tautan dokumen Surat Tugas petugas ini (berbeda dengan Surat Keputusan pada header jadwal).
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top py-2.5 px-4 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3 py-1.5" data-bs-dismiss="modal" style="font-size: 0.82rem;">Batal</button>
                    <button type="submit" class="btn-bps-orange py-1.5 px-3.5" style="font-size: 0.82rem;">
                        <i class="bi bi-check-lg me-1"></i> Simpan Jatah
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==============================================================
     MODAL TAMBAH PETUGAS KE JADWAL (TARIK CEPAT / SATUAN ORGANIK)
     ============================================================== -->
<div class="modal fade" id="addScheduleOfficerModal" tabindex="-1" aria-labelledby="addScheduleOfficerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow" style="border-radius: 20px; overflow: hidden;">
            <div class="modal-header border-bottom py-3 px-4 bg-light">
                <div class="d-flex align-items-center gap-2.5">
                    <div class="rounded-3 p-2 text-white d-flex align-items-center justify-content-center" style="background: linear-gradient(135deg, #2563EB, #1D4ED8); width: 36px; height: 36px;">
                        <i class="bi bi-person-plus-fill fs-6"></i>
                    </div>
                    <div>
                        <h6 class="modal-title fw-bold text-dark mb-0" id="addScheduleOfficerModalLabel">
                            Tambah Petugas ke Jadwal Agenda
                        </h6>
                        <span class="small text-muted" style="font-size: 0.72rem;">Tarik Cepat kelompok role kegiatan atau pilih satuan Pegawai Organik BPS</span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.schedules.officers.store', $schedule) }}" method="POST" id="addOfficerForm">
                @csrf
                <div class="modal-body p-4">
                    <!-- Pilihan Mode: 2 Kartu Interaktif Modern -->
                    <label class="form-label small fw-bold text-uppercase text-secondary mb-2" style="font-size: 0.7rem; letter-spacing: 0.05em;">
                        METODE PEMILIHAN PETUGAS:
                    </label>
                    <div class="row g-2.5 mb-3">
                        <div class="col-md-6">
                            <label class="mode-select-card active-amber w-100" id="cardModeGroup" for="modeGroup">
                                <div class="form-check p-0 m-0">
                                    <input class="form-check-input visually-hidden" type="radio" name="officer_mode" id="modeGroup" value="group" checked onchange="toggleAddMode()">
                                </div>
                                <div class="rounded-circle p-2 text-warning d-flex align-items-center justify-content-center flex-shrink-0" style="background: #FEF3C7; width: 36px; height: 36px;">
                                    <i class="bi bi-lightning-charge-fill fs-6 text-warning"></i>
                                </div>
                                <div class="overflow-hidden flex-grow-1">
                                    <div class="fw-bold text-dark d-flex align-items-center justify-content-between" style="font-size: 0.83rem;">
                                        <span>Tarik Cepat Kelompok Role</span>
                                        <i class="bi bi-check-circle-fill text-warning icon-check-group" style="font-size: 0.95rem;"></i>
                                    </div>
                                    <div class="text-muted mt-0.5" style="font-size: 0.72rem; line-height: 1.35;">
                                        Otomatis tarik seluruh PPL, PML, atau seluruh tim dari Kegiatan Induk.
                                    </div>
                                </div>
                            </label>
                        </div>
                        <div class="col-md-6">
                            <label class="mode-select-card w-100" id="cardModeSpecific" for="modeSpecific">
                                <div class="form-check p-0 m-0">
                                    <input class="form-check-input visually-hidden" type="radio" name="officer_mode" id="modeSpecific" value="specific" onchange="toggleAddMode()">
                                </div>
                                <div class="rounded-circle p-2 d-flex align-items-center justify-content-center flex-shrink-0" style="background: #EDE9FE; width: 36px; height: 36px; color: #7C3AED;">
                                    <i class="bi bi-building-check fs-6"></i>
                                </div>
                                <div class="overflow-hidden flex-grow-1">
                                    <div class="fw-bold text-dark d-flex align-items-center justify-content-between" style="font-size: 0.83rem;">
                                        <span>Pilih Satuan Pegawai Organik</span>
                                        <i class="bi bi-check-circle-fill icon-check-specific d-none" style="font-size: 0.95rem; color: #7C3AED !important;"></i>
                                    </div>
                                    <div class="text-muted mt-0.5" style="font-size: 0.72rem; line-height: 1.35;">
                                        Pilih langsung nama-nama pegawai organik BPS / Pengawas yang turun lapangan.
                                    </div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Panel Mode 1: Tarik Cepat Role -->
                    <div id="panelGroupMode" class="mb-3">
                        <div class="p-3 bg-light rounded-3 border">
                            <label class="form-label small fw-bold text-dark mb-1">
                                <i class="bi bi-diagram-3-fill text-warning me-1"></i> PILIH KELOMPOK ROLE KEGIATAN <span class="text-danger">*</span>
                            </label>
                            @if($schedule->assignment)
                                @php
                                    $pplTotal = $groupCounts['ppl'] ?? 0;
                                    $pmlTotal = $groupCounts['pml'] ?? 0;
                                    $pengawasTotal = $groupCounts['pengawas'] ?? 0;
                                    $unassignedRoles = $groupCounts['unassigned_roles'] ?? 0;
                                    $pplPmlTotal = $pplTotal + $pmlTotal;
                                    $allTotal = $groupCounts['total'] ?? 0;

                                    $pplRem = $groupCounts['ppl_remaining'] ?? $pplTotal;
                                    $pmlRem = $groupCounts['pml_remaining'] ?? $pmlTotal;
                                    $pengawasRem = $groupCounts['pengawas_remaining'] ?? $pengawasTotal;
                                    $pplPmlRem = $groupCounts['ppl_pml_remaining'] ?? ($pplRem + $pmlRem);
                                    $allRem = $groupCounts['total_remaining'] ?? $allTotal;

                                    $disablePpl = ($pplTotal === 0 || $pplRem === 0);
                                    $disablePml = ($pmlTotal === 0 || $pmlRem === 0);
                                    $disablePengawas = ($pengawasTotal === 0 || $pengawasRem === 0);
                                    $disablePplPml = ($pplPmlTotal === 0 || $pplPmlRem === 0);
                                    $disableAll = ($allTotal === 0 || $allRem === 0);

                                    $groupOptions = [
                                        'all_ppl' => [
                                            'disabled' => $disablePpl,
                                            'label' => $pplTotal === 0
                                                ? 'Semua Petugas PPL (Pendata Lapangan) — Tidak Ada di Kegiatan'
                                                : ($pplRem === 0
                                                    ? "Semua Petugas PPL ({$pplTotal} Orang) — Sudah Terpilih Semua"
                                                    : ($pplRem < $pplTotal
                                                        ? "Semua Petugas PPL (Pendata Lapangan) — Tersisa {$pplRem} dari {$pplTotal} Orang"
                                                        : "Semua Petugas PPL (Pendata Lapangan) — {$pplTotal} Orang")),
                                        ],
                                        'all_pml' => [
                                            'disabled' => $disablePml,
                                            'label' => $pmlTotal === 0
                                                ? 'Semua Petugas PML (Pemeriksa / Pengawas) — Tidak Ada di Kegiatan'
                                                : ($pmlRem === 0
                                                    ? "Semua Petugas PML ({$pmlTotal} Orang) — Sudah Terpilih Semua"
                                                    : ($pmlRem < $pmlTotal
                                                        ? "Semua Petugas PML (Pemeriksa / Pengawas) — Tersisa {$pmlRem} dari {$pmlTotal} Orang"
                                                        : "Semua Petugas PML (Pemeriksa / Pengawas) — {$pmlTotal} Orang")),
                                        ],
                                        'all_pengawas' => [
                                            'disabled' => $disablePengawas,
                                            'label' => $pengawasTotal === 0
                                                ? 'Semua Pengawas Kabupaten — Tidak Ada di Kegiatan'
                                                : ($pengawasRem === 0
                                                    ? "Semua Pengawas Kabupaten ({$pengawasTotal} Orang) — Sudah Terpilih Semua"
                                                    : ($pengawasRem < $pengawasTotal
                                                        ? "Semua Pengawas Kabupaten — Tersisa {$pengawasRem} dari {$pengawasTotal} Orang"
                                                        : "Semua Pengawas Kabupaten — {$pengawasTotal} Orang")),
                                        ],
                                        'ppl_pml' => [
                                            'disabled' => $disablePplPml,
                                            'label' => $pplPmlTotal === 0
                                                ? 'PPL + PML (Seluruh Tim Teknis Lapangan) — Tidak Ada di Kegiatan'
                                                : ($pplPmlRem === 0
                                                    ? "PPL + PML ({$pplPmlTotal} Orang) — Sudah Terpilih Semua"
                                                    : ($pplPmlRem < $pplPmlTotal
                                                        ? "PPL + PML (Seluruh Tim Teknis Lapangan) — Tersisa {$pplPmlRem} dari {$pplPmlTotal} Orang"
                                                        : "PPL + PML (Seluruh Tim Teknis Lapangan) — {$pplPmlTotal} Orang")),
                                        ],
                                        'all_officers' => [
                                            'disabled' => $disableAll,
                                            'label' => $allTotal === 0
                                                ? 'Seluruh Anggota Tim Terdaftar — Tidak Ada di Kegiatan'
                                                : ($allRem === 0
                                                    ? "Seluruh Anggota Tim Terdaftar ({$allTotal} Orang) — Sudah Terpilih Semua"
                                                    : ($allRem < $allTotal
                                                        ? "Seluruh Anggota Tim Terdaftar — Tersisa {$allRem} dari {$allTotal} Orang"
                                                        : "Seluruh Anggota Tim Terdaftar ({$allTotal} Orang)")),
                                        ],
                                    ];

                                    $firstEnabledGroup = collect($groupOptions)->search(fn($opt) => !$opt['disabled']);
                                    $allGroupsDisabled = ($firstEnabledGroup === false);
                                @endphp
                                <select name="officer_group" id="officer_group_select" class="form-select mb-2" data-all-disabled="{{ $allGroupsDisabled ? '1' : '0' }}" {{ $allGroupsDisabled ? 'disabled' : '' }}>
                                    @if($allGroupsDisabled)
                                        <option value="" selected disabled>-- Semua Kelompok Role Sudah Terpilih ke Jadwal Ini --</option>
                                    @endif
                                    @foreach($groupOptions as $val => $opt)
                                        <option value="{{ $val }}"
                                                {{ $opt['disabled'] ? 'disabled' : '' }}
                                                {{ (!$allGroupsDisabled && $firstEnabledGroup === $val) ? 'selected' : '' }}>
                                            {{ $opt['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                                @if($unassignedRoles > 0)
                                    <div class="alert alert-warning p-2 small mb-2 d-flex align-items-center gap-1.5" style="font-size: 0.75rem;">
                                        <i class="bi bi-exclamation-triangle-fill text-warning flex-shrink-0"></i>
                                        <span>Terdapat <strong>{{ $unassignedRoles }} petugas</strong> yang belum didelegasikan role di menu Survei &amp; Sensus.</span>
                                    </div>
                                @endif
                                @if($allGroupsDisabled)
                                    <div class="alert alert-success p-2 small mb-2 d-flex align-items-center gap-1.5" style="font-size: 0.75rem;">
                                        <i class="bi bi-check-circle-fill text-success"></i>
                                        <span>Seluruh anggota tim (PPL, PML, &amp; Pengawas) pada kegiatan ini sudah terdaftar di jadwal ini.</span>
                                    </div>
                                @endif
                                <div class="small text-muted d-flex align-items-center gap-1.5" style="font-size: 0.73rem;">
                                    <i class="bi bi-info-circle text-primary flex-shrink-0"></i>
                                    @if(!empty($groupCounts['from_master']))
                                        <span>Kegiatan belum memiliki penugasan tim khusus; otomatis menarik seluruh <strong>{{ $groupCounts['ppl'] ?? 0 }} PPL</strong> &amp; <strong>{{ $groupCounts['pml'] ?? 0 }} PML</strong> aktif BPS dan mendaftarkannya ke kegiatan ini.</span>
                                    @else
                                        <span>Menarik petugas terdaftar pada kegiatan: <strong>{{ $schedule->assignment->title }}</strong> (Tersedia: {{ $groupCounts['ppl'] ?? 0 }} PPL, {{ $groupCounts['pml'] ?? 0 }} PML, {{ $groupCounts['pengawas'] ?? 0 }} Pengawas Kab.{{ $unassignedRoles > 0 ? ", {$unassignedRoles} Belum Ada Role" : '' }}).</span>
                                    @endif
                                </div>
                            @else
                                <div class="alert alert-warning p-2.5 small mb-0">
                                    <i class="bi bi-exclamation-triangle me-1"></i> Agenda ini belum terikat dengan Kegiatan spesifik. Silakan hubungkan agenda ini ke kegiatan terlebih dahulu atau gunakan mode <strong>Pilih Satuan Pegawai Organik</strong> di atas.
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Panel Mode 2: Pilih Satuan Pegawai Organik -->
                    <div id="panelSpecificMode" class="mb-3 d-none">
                        <div class="p-3 bg-light rounded-3 border">
                            <!-- Header & Toolbar Satuan Pegawai Organik -->
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2.5">
                                <div>
                                    <label class="form-label small fw-bold text-dark mb-0">
                                        <i class="bi bi-person-badge-fill me-1" style="color: #7C3AED;"></i> DAFTAR PEGAWAI ORGANIK BPS <span class="text-danger">*</span>
                                    </label>
                                    <div class="text-muted" style="font-size: 0.71rem;">Hanya menampilkan data resmi Pegawai Organik BPS yang aktif</div>
                                </div>
                                <div class="d-flex align-items-center gap-1.5">
                                    <span id="selectedOrganikBadge" class="badge rounded-pill px-2.5 py-1 fw-bold" style="background: #F3E8FF; color: #7E22CE; border: 1px solid #E9D5FF; font-size: 0.72rem;">
                                        0 Terpilih
                                    </span>
                                    <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2.5 py-0.5" style="font-size: 0.7rem;" onclick="selectAllOrganik(true)">
                                        Pilih Semua
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2.5 py-0.5" style="font-size: 0.7rem;" onclick="selectAllOrganik(false)">
                                        Batal
                                    </button>
                                </div>
                            </div>

                            <!-- Live Quick Search Box -->
                            <div class="input-group input-group-sm mb-2.5">
                                <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                                <input type="text" id="searchOrganikInput" class="form-control border-start-0 ps-0" placeholder="Ketik nama atau NIP pegawai organik untuk mencari..." oninput="filterOrganikList()">
                                <button type="button" class="btn btn-outline-secondary" onclick="clearOrganikSearch()" title="Bersihkan pencarian"><i class="bi bi-x-lg"></i></button>
                            </div>

                            <!-- Scrollable Item List of Pegawai Organik -->
                            <div class="organik-list-container" id="organikListContainer">
                                @forelse($organikOfficers as $off)
                                    @php
                                        $nipDisplay = $off->nip ?: ($off->nik ?: ($off->username ?: ''));
                                        $isAlreadyAdded = $schedule->scheduleOfficers->contains('user_id', $off->id);
                                    @endphp
                                    <div class="organik-item-card {{ $isAlreadyAdded ? 'opacity-50 bg-light' : '' }}" 
                                         id="organikCard_{{ $off->id }}" 
                                         data-name="{{ strtolower($off->name) }}" 
                                         data-nip="{{ strtolower($nipDisplay) }}"
                                         style="{{ $isAlreadyAdded ? 'cursor: not-allowed;' : '' }}"
                                         onclick="toggleOrganikCard({{ $off->id }})">
                                        <div class="d-flex align-items-center gap-2.5 overflow-hidden">
                                            <input class="form-check-input organik-checkbox me-1" 
                                                   type="checkbox" 
                                                   name="user_ids[]" 
                                                   value="{{ $off->id }}" 
                                                   id="chkOrganik_{{ $off->id }}"
                                                   {{ $isAlreadyAdded ? 'disabled' : '' }}
                                                   onclick="event.stopPropagation(); syncOrganikCardVisual({{ $off->id }});">
                                            
                                            <div class="organik-avatar-circle">
                                                {{ strtoupper(substr($off->name, 0, 1)) }}
                                            </div>

                                            <div class="overflow-hidden">
                                                <div class="fw-bold text-dark text-truncate" style="font-size: 0.82rem;" title="{{ $off->name }}">
                                                    {{ $off->name }}
                                                </div>
                                                <div class="d-flex align-items-center gap-1.5 flex-wrap mt-0.5">
                                                    <span class="badge rounded-pill px-2 py-0.2" style="background: #F3E8FF; color: #7E22CE; border: 1px solid #E9D5FF; font-size: 0.65rem;">
                                                        <i class="bi bi-building me-0.5"></i> Organik
                                                    </span>
                                                    @if($nipDisplay)
                                                        <span class="text-muted" style="font-size: 0.7rem;">
                                                            NIP: {{ $nipDisplay }}
                                                        </span>
                                                    @endif
                                                    @if($off->position)
                                                        <span class="text-secondary text-truncate" style="font-size: 0.68rem; max-width: 180px;" title="{{ $off->position }}">
                                                            &bull; {{ $off->position }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>

                                        <div class="d-flex align-items-center gap-1.5 flex-shrink-0 ms-2">
                                            @if($isAlreadyAdded)
                                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-2 py-0.5" style="font-size: 0.65rem;">
                                                    <i class="bi bi-check2"></i> Sudah di Jadwal
                                                </span>
                                            @endif
                                            <span class="badge bg-white text-secondary border rounded-pill px-2 py-0.5" style="font-size: 0.67rem;">
                                                {{ $off->field_role === 'PML' ? 'Pengawas / PML' : 'Petugas' }}
                                            </span>
                                        </div>
                                    </div>
                                @empty
                                    <div class="text-center py-4 text-muted small">
                                        <i class="bi bi-person-x fs-3 d-block mb-1 text-secondary opacity-50"></i>
                                        Belum ada data pegawai organik yang terdaftar dalam sistem.
                                    </div>
                                @endforelse

                                <div id="noMatchOrganik" class="text-center py-4 text-muted small d-none">
                                    <i class="bi bi-search fs-3 d-block mb-1 text-secondary opacity-50"></i>
                                    Pegawai organik dengan kata kunci tersebut tidak ditemukan.
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Pengaturan Kuota Default untuk Petugas yang Ditambahkan -->
                    <div class="p-3 bg-light rounded-3 border">
                        <div class="small fw-bold text-dark text-uppercase mb-2">
                            <i class="bi bi-sliders text-primary me-1"></i> Alokasi Jatah Awal Petugas:
                        </div>
                        <div class="row g-2.5">
                            <div class="col-md-3 col-6">
                                <label class="form-label small fw-semibold text-secondary mb-1">JUMLAH SAMPEL</label>
                                <input type="number" name="sample_quota" class="form-control form-control-sm" min="0" value="{{ $schedule->sample_quota ?? 0 }}">
                            </div>
                            <div class="col-md-3 col-6">
                                <label class="form-label small fw-semibold text-secondary mb-1">SATUAN SAMPEL</label>
                                <select name="sample_unit" class="form-select form-select-sm">
                                    <option value="Rumah Tangga" {{ ($schedule->sample_unit ?? 'Rumah Tangga') === 'Rumah Tangga' ? 'selected' : '' }}>Rumah Tangga</option>
                                    <option value="Usaha" {{ ($schedule->sample_unit ?? '') === 'Usaha' ? 'selected' : '' }}>Usaha</option>
                                    <option value="Keluarga" {{ ($schedule->sample_unit ?? '') === 'Keluarga' ? 'selected' : '' }}>Keluarga</option>
                                    <option value="Sensus" {{ ($schedule->sample_unit ?? '') === 'Sensus' ? 'selected' : '' }}>Sensus</option>
                                    <option value="Blok Sensus" {{ ($schedule->sample_unit ?? '') === 'Blok Sensus' ? 'selected' : '' }}>Blok Sensus</option>
                                    <option value="SLS" {{ ($schedule->sample_unit ?? '') === 'SLS' ? 'selected' : '' }}>SLS</option>
                                    <option value="Responden" {{ ($schedule->sample_unit ?? '') === 'Responden' ? 'selected' : '' }}>Responden</option>
                                </select>
                            </div>
                            <div class="col-md-3 col-6">
                                <label class="form-label small fw-semibold text-secondary mb-1">JUMLAH PERJADIN</label>
                                <input type="number" name="perjadin_quota" class="form-control form-control-sm" min="0" max="1" step="1" value="{{ min(1, max(0, (int) ($schedule->perjadin_quota ?? 1))) }}" oninput="clampPerjadinQuotaInput(this)" onchange="clampPerjadinQuotaInput(this)">
                            </div>
                            <div class="col-md-3 col-6">
                                <label class="form-label small fw-semibold text-secondary mb-1">SATUAN PERJADIN</label>
                                <select name="perjadin_unit" id="add_officer_perjadin_unit" class="form-select form-select-sm" onchange="syncPerjadinCostFields('add_officer', this.value)">
                                    <option value="">-- Pilih Satuan --</option>
                                    <option value="OK" {{ strtoupper($schedule->perjadin_unit ?? '') === 'OK' ? 'selected' : '' }}>OK (≤8 Jam dalam kota)</option>
                                    <option value="OP" {{ strtoupper($schedule->perjadin_unit ?? '') === 'OP' ? 'selected' : '' }}>OP (>8 Jam dalam kota)</option>
                                </select>
                            </div>
                            <div class="col-12">
                                @include('admin.schedules._perjadin_cost_fields', [
                                    'prefix' => 'add_officer',
                                    'unit' => $schedule->perjadin_unit ?? '',
                                    'transportCost' => $schedule->transport_cost,
                                    'dailyAllowance' => $schedule->daily_allowance,
                                    'compact' => true,
                                ])
                            </div>
                            <div class="col-md-5 col-12">
                                <label class="form-label small fw-semibold text-secondary mb-1">TGL PELAKSANAAN LAPANGAN (OPSIONAL)</label>
                                <input type="date" name="execution_date" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-7 col-12">
                                <label class="form-label small fw-semibold text-secondary mb-1">LOKASI TUJUAN PERJALANAN (OPSIONAL)</label>
                                <input type="text" name="destination_location" class="form-control form-control-sm" maxlength="255" placeholder="Kosongkan untuk mengikuti wilayah tugas petugas / jadwal ({{ $schedule->destination_location ?: ($schedule->location ?: 'Wilayah Tugas') }})">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top py-2.5 px-4 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3 py-1.5" data-bs-dismiss="modal" style="font-size: 0.82rem;">Batal</button>
                    <button type="submit" id="btnAddOfficersSubmit" class="btn-bps-orange py-1.5 px-3.5" style="font-size: 0.82rem;" {{ (!$schedule->assignment || !empty($allGroupsDisabled)) ? 'disabled' : '' }}>
                        <i class="bi bi-person-plus-fill me-1"></i> Tambahkan ke Jadwal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==============================================================
     MODAL EDIT HEADER JADWAL, LOKASI ASAL & TUJUAN
     ============================================================== -->
<div class="modal fade" id="editScheduleModal" tabindex="-1" aria-labelledby="editScheduleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow" style="border-radius: 20px; overflow: hidden;">
            <div class="modal-header border-bottom py-3 px-4 bg-light">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-3 p-1.5 text-white d-flex align-items-center justify-content-center bg-warning" style="width: 32px; height: 32px;">
                        <i class="bi bi-pencil-square"></i>
                    </div>
                    <h6 class="modal-title fw-bold text-dark mb-0" id="editScheduleModalLabel">
                        Edit Header Jadwal, Lokasi &amp; Jatah Default
                    </h6>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.schedules.update', $schedule) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">NAMA / JUDUL AGENDA <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" value="{{ $schedule->title }}" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">KEGIATAN TERKAIT</label>
                            <select id="edit_sched_assignment" name="assignment_id" class="form-select">
                                <option value="">-- Tidak Terikat Kegiatan Tertentu --</option>
                                @foreach($assignments as $assignment)
                                    <option value="{{ $assignment->id }}" {{ $schedule->assignment_id == $assignment->id ? 'selected' : '' }}>
                                        {{ $assignment->title }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary" for="show_edit_status">STATUS JADWAL <span class="text-danger">*</span></label>
                            <select id="show_edit_status" name="status" class="form-select" required>
                                <option value="scheduled" {{ $schedule->status === 'scheduled' ? 'selected' : '' }}>Terjadwal</option>
                                <option value="in_progress" {{ $schedule->status === 'in_progress' ? 'selected' : '' }}>Sedang Berlangsung</option>
                                <option value="completed" {{ $schedule->status === 'completed' ? 'selected' : '' }}>Selesai</option>
                                <option value="cancelled" {{ $schedule->status === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
                            </select>
                        </div>
                    </div>

                    <!-- 2 Kolom Lokasi: Asal & Tujuan -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary" for="show_edit_origin_location">LOKASI ASAL PERJALANAN <span class="text-danger">*</span></label>
                            @php
                                $currentOrigin = trim((string) ($schedule->origin_location ?? ''));
                                $lowerOrigin = strtolower($currentOrigin);
                                if (str_contains($lowerOrigin, 'wilayah asal') || str_contains($lowerOrigin, 'wilayah tugas')) {
                                    $selectedOrigin = \App\Models\Schedule::ORIGIN_WILAYAH_TUGAS;
                                } elseif ($currentOrigin === '' || in_array($lowerOrigin, ['kantor bps kolaka utara', 'kantor bps kabupaten kolaka utara'], true)) {
                                    $selectedOrigin = \App\Models\Schedule::ORIGIN_KANTOR_BPS;
                                } else {
                                    $selectedOrigin = $currentOrigin;
                                }
                                $originOptions = \App\Models\Schedule::originLocationOptions();
                                if (!in_array($selectedOrigin, $originOptions, true)) {
                                    $originOptions[] = $selectedOrigin;
                                }
                            @endphp
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="bi bi-geo-alt text-primary"></i></span>
                                <select id="show_edit_origin_location" name="origin_location" class="form-select" required>
                                    @foreach($originOptions as $originOption)
                                        <option value="{{ $originOption }}" @selected($selectedOrigin === $originOption)>{{ $originOption }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">LOKASI TUJUAN PERJALANAN (OPSIONAL)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="bi bi-geo-alt-fill text-danger"></i></span>
                                <input type="text" name="destination_location" class="form-control" value="{{ $schedule->resolvedDestinationSummary('') }}" placeholder="Kosongkan untuk mengambil Wilayah Tugas pada menu Survei & Sensus">
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary" for="show_edit_start">WAKTU MULAI <span class="text-danger">*</span></label>
                            <input type="datetime-local" id="show_edit_start" name="start_time" class="form-control" value="{{ $schedule->start_time->format('Y-m-d\TH:i') }}" onchange="syncShowScheduleStatusFromDates()" oninput="syncShowScheduleStatusFromDates()" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary" for="show_edit_end">WAKTU SELESAI <span class="text-danger">*</span></label>
                            <input type="datetime-local" id="show_edit_end" name="end_time" class="form-control" value="{{ $schedule->end_time->format('Y-m-d\TH:i') }}" onchange="syncShowScheduleStatusFromDates()" oninput="syncShowScheduleStatusFromDates()" required>
                        </div>
                    </div>

                    <!-- 4 Kolom Jatah Default -->
                    <div class="p-3 bg-light rounded-3 border mb-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <label class="form-label small fw-bold text-dark mb-0 d-flex align-items-center gap-1.5">
                                <i class="bi bi-sliders text-primary"></i> JATAH DEFAULT LAPANGAN (SAMPEL &amp; PERJADIN)
                            </label>
                            <span class="badge bg-white text-secondary border" style="font-size: 0.68rem;">Dapat diubah atau dinolkan</span>
                        </div>
                        <div class="row g-2.5">
                            <div class="col-md-3 col-6">
                                <label class="form-label small fw-semibold text-secondary mb-1">JUMLAH SAMPEL</label>
                                <input type="number" name="sample_quota" class="form-control form-control-sm" min="0" value="{{ $schedule->sample_quota ?? 0 }}">
                            </div>
                            <div class="col-md-3 col-6">
                                <label class="form-label small fw-semibold text-secondary mb-1">SATUAN SAMPEL</label>
                                <select name="sample_unit" class="form-select form-select-sm">
                                    <option value="Rumah Tangga" {{ ($schedule->sample_unit ?? 'Rumah Tangga') === 'Rumah Tangga' ? 'selected' : '' }}>Rumah Tangga</option>
                                    <option value="Usaha" {{ ($schedule->sample_unit ?? '') === 'Usaha' ? 'selected' : '' }}>Usaha</option>
                                    <option value="Keluarga" {{ ($schedule->sample_unit ?? '') === 'Keluarga' ? 'selected' : '' }}>Keluarga</option>
                                    <option value="Sensus" {{ ($schedule->sample_unit ?? '') === 'Sensus' ? 'selected' : '' }}>Sensus</option>
                                    <option value="Blok Sensus" {{ ($schedule->sample_unit ?? '') === 'Blok Sensus' ? 'selected' : '' }}>Blok Sensus</option>
                                    <option value="SLS" {{ ($schedule->sample_unit ?? '') === 'SLS' ? 'selected' : '' }}>SLS</option>
                                    <option value="Responden" {{ ($schedule->sample_unit ?? '') === 'Responden' ? 'selected' : '' }}>Responden</option>
                                </select>
                            </div>
                            <div class="col-md-3 col-6">
                                <label class="form-label small fw-semibold text-secondary mb-1">JUMLAH PERJADIN</label>
                                <input type="number" name="perjadin_quota" class="form-control form-control-sm" min="0" max="1" step="1" value="{{ min(1, max(0, (int) ($schedule->perjadin_quota ?? 1))) }}" oninput="clampPerjadinQuotaInput(this)" onchange="clampPerjadinQuotaInput(this)">
                            </div>
                            <div class="col-md-3 col-6">
                                <label class="form-label small fw-semibold text-secondary mb-1">SATUAN PERJADIN</label>
                                <select name="perjadin_unit" id="detail_edit_sched_perjadin_unit" class="form-select form-select-sm" onchange="syncPerjadinCostFields('detail_edit_sched', this.value)">
                                    <option value="">-- Pilih Satuan --</option>
                                    <option value="OK" {{ strtoupper($schedule->perjadin_unit ?? '') === 'OK' ? 'selected' : '' }}>OK (≤8 Jam dalam kota)</option>
                                    <option value="OP" {{ strtoupper($schedule->perjadin_unit ?? '') === 'OP' ? 'selected' : '' }}>OP (>8 Jam dalam kota)</option>
                                </select>
                            </div>
                            <div class="col-12">
                                @include('admin.schedules._perjadin_cost_fields', [
                                    'prefix' => 'detail_edit_sched',
                                    'unit' => $schedule->perjadin_unit ?? '',
                                    'transportCost' => $schedule->transport_cost,
                                    'dailyAllowance' => $schedule->daily_allowance,
                                    'compact' => true,
                                ])
                            </div>
                        </div>

                        <!-- Opsi Sinkronisasi Otomatis ke Seluruh Petugas Terdaftar -->
                        <div class="mt-2.5 pt-2.5 border-top">
                            <div class="form-check form-switch mb-1">
                                <input class="form-check-input" type="checkbox" name="sync_to_officers" value="1" id="sync_to_officers" checked>
                                <label class="form-check-label fw-bold text-dark small" for="sync_to_officers">
                                    <i class="bi bi-arrow-repeat text-primary me-1"></i> Terapkan perubahan jatah sampel &amp; perjadin ini ke seluruh petugas terdaftar ({{ $schedule->scheduleOfficers->count() }} orang)
                                </label>
                            </div>
                            <div class="text-muted ms-4" style="font-size: 0.73rem;">
                                Seluruh kuota sampel dan perjadin petugas di jadwal ini akan otomatis diperbarui mengikuti nilai di atas tanpa harus mengedit satu per satu.
                            </div>
                        </div>
                    </div>

                    @include('admin.partials._basis_fields', [
                        'prefix' => 'detail_edit_sched',
                        'defaults' => [
                            'basis_dipa' => $schedule->basis_dipa ?: ($schedule->assignment?->basis_dipa ?: \App\Models\OfficerReport::getMasterBasisSettings()['basis_dipa']),
                            'sk_number' => $schedule->sk_number,
                            'sk_date' => $schedule->sk_date?->format('Y-m-d'),
                            'sk_subject' => $schedule->sk_subject,
                            'sk_document_link' => $schedule->sk_document_link,
                            'kode_MAK' => $schedule->kode_MAK,
                        ],
                        'required' => false,
                        'mode' => 'sk',
                    ])

                    <div class="mb-0">
                        <label class="form-label small fw-semibold text-secondary">CATATAN / PERLENGKAPAN</label>
                        <textarea name="notes" class="form-control" rows="2">{{ $schedule->notes }}</textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top py-2.5 px-4 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3 py-1.5" data-bs-dismiss="modal" style="font-size: 0.82rem;">Batal</button>
                    <button type="submit" class="btn-bps-orange py-1.5 px-3" style="font-size: 0.82rem;">
                        <i class="bi bi-check-lg me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==============================================================
     MODAL UPLOAD EXCEL DAFTAR PETUGAS & ALOKASI JATAH LAPANGAN
     ============================================================== -->
<div class="modal fade" id="uploadScheduleOfficersModal" tabindex="-1" aria-labelledby="uploadScheduleOfficersModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <form id="importScheduleOfficersExcelForm" action="{{ route('admin.schedules.officers.import-excel', $schedule) }}" method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow" style="border-radius: 20px; overflow: hidden; max-height: 90vh; display: flex; flex-direction: column;">
            @csrf
            <div class="modal-header border-bottom flex-shrink-0 py-3 px-4 bg-light">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-3 p-1.5 text-white d-flex align-items-center justify-content-center bg-success" style="width: 34px; height: 34px;">
                        <i class="bi bi-file-earmark-arrow-up-fill"></i>
                    </div>
                    <div>
                        <h6 class="modal-title fw-bold text-dark mb-0" id="uploadScheduleOfficersModalLabel">
                            Upload Excel &amp; Perbarui Daftar Petugas &amp; Alokasi Jatah
                        </h6>
                        <span class="small text-muted" style="font-size: 0.72rem;">Unggah file Excel yang sudah diubah agar data tabel petugas agenda ini langsung mengikuti isi Excel</span>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('admin.schedules.officers.export', $schedule) }}" class="btn btn-xs btn-outline-success rounded-pill px-2.5 py-1" style="font-size: 0.75rem;" title="Unduh Data Excel Saat Ini">
                        <i class="bi bi-download me-1"></i> Download Excel Saat Ini (.xlsx)
                    </a>
                    <button type="button" class="btn-close ms-2" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
            <div class="modal-body p-4" style="flex: 1 1 auto; overflow-y: auto; min-height: 0;">
                    <div class="alert alert-info py-2.5 px-3 mb-3 rounded-3 small d-flex align-items-start gap-2">
                        <i class="bi bi-info-circle-fill text-primary fs-6 mt-0.5 flex-shrink-0"></i>
                        <div>
                            Gunakan berkas hasil <strong>Download Excel</strong> lalu edit kolom yang ingin diubah. Saat diunggah, sistem otomatis mengubah kode angka menjadi nama satuan lengkap:
                            <div class="mt-1.5 d-flex flex-column gap-1" style="font-size: 0.74rem;">
                                <div><strong>Satuan Sampel:</strong> <code>1</code> = Rumah Tangga, <code>2</code> = Usaha, <code>3</code> = Keluarga, <code>4</code> = Sensus, <code>5</code> = Blok Sensus, <code>6</code> = SLS, <code>7</code> = Responden</div>
                                <div><strong>Satuan Perjadin:</strong> <code>1</code> = OK (&le;8 jam), <code>2</code> = OP (&gt;8 jam)</div>
                            </div>
                        </div>
                    </div>

                    <div class="p-3 bg-light rounded-3 border mb-3">
                        <label class="form-label small fw-semibold text-secondary mb-1">
                            <i class="bi bi-folder2-open me-1 text-primary"></i> PILIH BERKAS EXCEL (.xlsx / .xls / .csv) <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <input type="file" name="excel_file" id="scheduleOfficersExcelInput" class="form-control" accept=".xlsx,.xls,.csv,.txt" required>
                            <button type="button" id="btnPreviewScheduleOfficersExcel" class="btn btn-primary px-3" onclick="previewScheduleOfficersExcel()">
                                <i class="bi bi-eye-fill me-1"></i> Baca &amp; Pratinjau
                            </button>
                        </div>
                        <div id="scheduleOfficersExcelStatusAlert" class="mt-2.5 alert d-none mb-0 p-2.5 small" role="alert"></div>
                    </div>

                    <div id="scheduleOfficersPreviewContainer" class="d-none">
                        <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-success rounded-pill px-2.5 py-1" id="officersPreviewCountBadge">0 Baris Terbaca</span>
                                <span class="small text-muted">Periksa pratinjau data sebelum diterapkan</span>
                            </div>
                        </div>
                        <div class="table-responsive rounded-3 border" style="max-height: 320px; overflow-y: auto;">
                            <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.76rem;">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th class="text-center">No.</th>
                                        <th>Petugas &amp; NIP/ID</th>
                                        <th class="text-center">Role</th>
                                        <th class="text-center">Tgl Lapangan</th>
                                        <th class="text-center">Sampel</th>
                                        <th class="text-center">Perjadin &amp; Biaya</th>
                                        <th>Lokasi Tujuan</th>
                                        <th>Dasar Surat Tugas</th>
                                        <th class="text-center">Validasi</th>
                                    </tr>
                                </thead>
                                <tbody id="scheduleOfficersPreviewTableBody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top flex-shrink-0 py-2.5 px-4 d-flex justify-content-between align-items-center">
                    <span class="small text-muted">Data daftar petugas pada agenda ini akan diperbarui sesuai isi Excel.</span>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-3 py-1.5" data-bs-dismiss="modal" style="font-size: 0.82rem;">Batal</button>
                        <button type="submit" id="btnSubmitImportScheduleOfficers" class="btn btn-success rounded-pill px-3.5 py-1.5 fw-semibold" style="font-size: 0.82rem;">
                            <i class="bi bi-check2-circle me-1"></i> Simpan &amp; Perbarui Daftar Petugas
                        </button>
                    </div>
                </div>
        </form>
    </div>
</div>
@endif

@endsection

@push('scripts')
<script>
    function toggleAddMode() {
        const isGroup = document.getElementById('modeGroup').checked;
        const panelGroup = document.getElementById('panelGroupMode');
        const panelSpecific = document.getElementById('panelSpecificMode');
        const cardGroup = document.getElementById('cardModeGroup');
        const cardSpecific = document.getElementById('cardModeSpecific');
        const iconCheckGroup = document.querySelector('.icon-check-group');
        const iconCheckSpecific = document.querySelector('.icon-check-specific');
        const submitBtn = document.getElementById('btnAddOfficersSubmit');
        const groupSelect = document.getElementById('officer_group_select');
        const allGroupsDisabled = !groupSelect || groupSelect.getAttribute('data-all-disabled') === '1';

        if (isGroup) {
            panelGroup.classList.remove('d-none');
            panelSpecific.classList.add('d-none');
            if (cardGroup) {
                cardGroup.classList.add('active-amber');
            }
            if (cardSpecific) {
                cardSpecific.classList.remove('active-purple');
            }
            if (iconCheckGroup) iconCheckGroup.classList.remove('d-none');
            if (iconCheckSpecific) iconCheckSpecific.classList.add('d-none');
            if (submitBtn) submitBtn.disabled = allGroupsDisabled;
        } else {
            panelGroup.classList.add('d-none');
            panelSpecific.classList.remove('d-none');
            if (cardGroup) {
                cardGroup.classList.remove('active-amber');
            }
            if (cardSpecific) {
                cardSpecific.classList.add('active-purple');
            }
            if (iconCheckGroup) iconCheckGroup.classList.add('d-none');
            if (iconCheckSpecific) iconCheckSpecific.classList.remove('d-none');
            if (submitBtn) submitBtn.disabled = false;
        }
    }

    function toggleOrganikCard(id) {
        const chk = document.getElementById('chkOrganik_' + id);
        if (!chk || chk.disabled) return;
        chk.checked = !chk.checked;
        syncOrganikCardVisual(id);
    }

    function syncOrganikCardVisual(id) {
        const chk = document.getElementById('chkOrganik_' + id);
        const card = document.getElementById('organikCard_' + id);
        if (!chk || !card) return;
        if (chk.checked) {
            card.classList.add('selected');
        } else {
            card.classList.remove('selected');
        }
        updateOrganikCount();
    }

    function updateOrganikCount() {
        const checkboxes = document.querySelectorAll('.organik-checkbox:checked');
        const badge = document.getElementById('selectedOrganikBadge');
        if (badge) {
            badge.textContent = checkboxes.length + ' Terpilih';
            if (checkboxes.length > 0) {
                badge.style.background = '#7C3AED';
                badge.style.color = '#FFFFFF';
            } else {
                badge.style.background = '#F3E8FF';
                badge.style.color = '#7E22CE';
            }
        }
    }

    function selectAllOrganik(check) {
        const cards = document.querySelectorAll('.organik-item-card');
        cards.forEach(card => {
            if (card.style.display !== 'none') {
                const chk = card.querySelector('.organik-checkbox');
                if (chk && !chk.disabled) {
                    chk.checked = check;
                    if (check) {
                        card.classList.add('selected');
                    } else {
                        card.classList.remove('selected');
                    }
                }
            }
        });
        updateOrganikCount();
    }

    function filterOrganikList() {
        const query = (document.getElementById('searchOrganikInput')?.value || '').toLowerCase().trim();
        const cards = document.querySelectorAll('.organik-item-card');
        let visibleCount = 0;

        cards.forEach(card => {
            const name = card.getAttribute('data-name') || '';
            const nip = card.getAttribute('data-nip') || '';
            if (name.includes(query) || nip.includes(query)) {
                card.style.display = 'flex';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        const noMatch = document.getElementById('noMatchOrganik');
        if (noMatch) {
            if (visibleCount === 0 && cards.length > 0) {
                noMatch.classList.remove('d-none');
            } else {
                noMatch.classList.add('d-none');
            }
        }
    }

    function clearOrganikSearch() {
        const input = document.getElementById('searchOrganikInput');
        if (input) {
            input.value = '';
            filterOrganikList();
            input.focus();
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('addOfficerForm')?.addEventListener('submit', function(e) {
            const isSpecific = document.getElementById('modeSpecific')?.checked;
            if (isSpecific) {
                const checked = document.querySelectorAll('.organik-checkbox:checked');
                if (checked.length === 0) {
                    e.preventDefault();
                    alert('Silakan pilih minimal satu Pegawai Organik dari daftar untuk ditambahkan ke jadwal.');
                }
            }
        });
    });

    function openEditOfficerQuotaModal(officer, officerName, resolvedDest = '') {
        const form = document.getElementById('editOfficerQuotaForm');
        form.action = '/admin/schedules/{{ $schedule->id }}/officers/' + officer.id;

        document.getElementById('modalOfficerName').textContent = officerName || (officer.user ? officer.user.name : '-');
        document.getElementById('modalOfficerRole').textContent = (officer.activity_role || (officer.user ? officer.user.field_role : 'PPL'));

        const execDateInput = document.getElementById('officer_execution_date');
        if (execDateInput) {
            execDateInput.value = officer.execution_date ? String(officer.execution_date).substring(0, 10) : '';
        }

        document.getElementById('officer_sample_quota').value = officer.sample_quota !== null && officer.sample_quota !== undefined ? officer.sample_quota : 0;
        document.getElementById('officer_sample_unit').value = officer.sample_unit || 'Rumah Tangga';
        const rawOfficerPerjadin = (officer.perjadin_quota !== null && officer.perjadin_quota !== undefined)
            ? parseInt(officer.perjadin_quota, 10)
            : 1;
        document.getElementById('officer_perjadin_quota').value = (rawOfficerPerjadin === 0) ? 0 : 1;
        const rawUnit = officer.perjadin_unit ? String(officer.perjadin_unit).toUpperCase() : '';
        document.getElementById('officer_perjadin_unit').value = rawUnit;
        if (typeof syncPerjadinCostFields === 'function') {
            syncPerjadinCostFields(
                'officer',
                rawUnit,
                officer.transport_cost !== undefined ? officer.transport_cost : null,
                officer.daily_allowance !== undefined ? officer.daily_allowance : null
            );
        }
        const destInput = document.getElementById('officer_destination_location');
        const destHint = document.getElementById('modalOfficerResolvedDestHint');
        if (destHint) {
            destHint.textContent = resolvedDest || @json($schedule->destination_location ?: ($schedule->location ?: 'Wilayah Tugas'));
        }
        if (destInput) {
            destInput.value = officer.destination_location || '';
            destInput.placeholder = resolvedDest
                ? ('Otomatis sesuai Wilayah Tugas: ' + resolvedDest)
                : 'Kosongkan untuk mengikuti lokasi jadwal / wilayah tugas kegiatan';
        }
        if (document.getElementById('officer_is_active')) {
            document.getElementById('officer_is_active').checked = !!officer.is_active;
        }
        const stNumInput = document.getElementById('officer_st_number');
        const stDateInput = document.getElementById('officer_st_date');
        const stSubjInput = document.getElementById('officer_st_subject');
        const stLinkInput = document.getElementById('officer_st_document_link');
        if (stNumInput) stNumInput.value = officer.st_number || '';
        if (stDateInput) stDateInput.value = officer.st_date ? String(officer.st_date).substring(0, 10) : '';
        if (stSubjInput) stSubjInput.value = officer.st_subject || '';
        if (stLinkInput) stLinkInput.value = officer.st_document_link || '';

        syncOfficerBasisRequired();
        syncOfficerStLinkPreview();

        const modal = new bootstrap.Modal(document.getElementById('editOfficerQuotaModal'));
        modal.show();
    }

    function syncOfficerBasisRequired() {
        const quotaVal = parseInt(document.getElementById('officer_perjadin_quota')?.value || '0', 10) || 0;
        const isRequired = quotaVal >= 1;

        document.querySelectorAll('.officer-st-required-mark').forEach(el => {
            el.classList.toggle('d-none', !isRequired);
        });

        ['officer_st_number', 'officer_st_date', 'officer_st_subject'].forEach(id => {
            const inp = document.getElementById(id);
            if (inp) {
                inp.required = isRequired;
            }
        });
    }

    function syncOfficerStLinkPreview() {
        const stLinkInput = document.getElementById('officer_st_document_link');
        const previewBtn = document.getElementById('officer_st_link_preview');
        if (!stLinkInput || !previewBtn) return;

        const val = (stLinkInput.value || '').trim();
        if (/^https?:\/\//i.test(val)) {
            previewBtn.href = val;
            previewBtn.classList.remove('d-none');
        } else {
            previewBtn.href = '#';
            previewBtn.classList.add('d-none');
        }
    }

    function clampPerjadinQuotaInput(input) {
        if (!input) return;
        const raw = String(input.value || '').trim();
        if (raw === '') return;
        const num = parseInt(raw, 10);
        if (isNaN(num) || num <= 0) {
            input.value = 0;
        } else {
            input.value = 1;
        }
    }

    function setZeroQuota() {
        document.getElementById('officer_sample_quota').value = 0;
        document.getElementById('officer_perjadin_quota').value = 0;
        syncOfficerBasisRequired();
    }

    function escapeOfficerExcelHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function previewScheduleOfficersExcel() {
        const fileInput = document.getElementById('scheduleOfficersExcelInput');
        const alertBox = document.getElementById('scheduleOfficersExcelStatusAlert');
        const btn = document.getElementById('btnPreviewScheduleOfficersExcel');
        const previewContainer = document.getElementById('scheduleOfficersPreviewContainer');
        const tbody = document.getElementById('scheduleOfficersPreviewTableBody');
        const countBadge = document.getElementById('officersPreviewCountBadge');

        if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
            alertBox.className = 'mt-2.5 alert alert-warning p-2.5 small mb-0';
            alertBox.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i> Silakan pilih berkas Excel (.xlsx) atau CSV terlebih dahulu.';
            alertBox.classList.remove('d-none');
            fileInput?.focus();
            return;
        }

        const formData = new FormData();
        formData.append('excel_file', fileInput.files[0]);
        formData.append('_token', @json(csrf_token()));

        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Membaca...';

        alertBox.className = 'mt-2.5 alert alert-info p-2.5 small mb-0';
        alertBox.innerHTML = '<span class="spinner-border spinner-border-sm text-primary me-1"></span> Sedang membaca daftar petugas &amp; alokasi jatah dari Excel...';
        alertBox.classList.remove('d-none');

        fetch(@json(route('admin.schedules.officers.preview-excel', $schedule)), {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            }
        })
        .then(async response => {
            const data = await response.json();
            if (!response.ok) {
                throw new Error(data.message || 'Gagal membaca berkas Excel.');
            }
            return data;
        })
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-eye-fill me-1"></i> Baca &amp; Pratinjau';

            const rows = data.rows || [];
            tbody.innerHTML = '';

            rows.forEach(item => {
                const tr = document.createElement('tr');
                if (!item.is_matched) {
                    tr.className = 'table-danger';
                }
                const costParts = [];
                if (item.transport_cost !== null && item.transport_cost !== undefined) {
                    costParts.push('Translok Rp ' + Number(item.transport_cost).toLocaleString('id-ID'));
                }
                if (item.perjadin_unit === 'OP' && item.daily_allowance !== null && item.daily_allowance !== undefined) {
                    costParts.push('Harian Rp ' + Number(item.daily_allowance).toLocaleString('id-ID'));
                }
                const stText = [item.st_number || item.sk_number, item.st_date || item.sk_date, item.st_subject || item.sk_subject].filter(Boolean).join(' • ') || '-';
                const statusBadge = item.is_matched
                    ? '<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Cocok</span>'
                    : '<span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill">User Tidak Ditemukan</span>';

                tr.innerHTML = `
                    <td class="text-center fw-semibold">${item.no}</td>
                    <td>
                        <div class="fw-bold text-dark">${escapeOfficerExcelHtml(item.officer_name)}</div>
                        <div class="text-muted">${escapeOfficerExcelHtml(item.nip_id)} &bull; ${escapeOfficerExcelHtml(item.member_type_label)}</div>
                    </td>
                    <td class="text-center"><span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill">${escapeOfficerExcelHtml(item.activity_role)}</span></td>
                    <td class="text-center">${escapeOfficerExcelHtml(item.execution_date || '-')}</td>
                    <td class="text-center">${escapeOfficerExcelHtml(item.sample_quota)} ${escapeOfficerExcelHtml(item.sample_unit)}</td>
                    <td class="text-center">
                        <div class="fw-semibold">${escapeOfficerExcelHtml(item.perjadin_quota)} ${escapeOfficerExcelHtml(item.perjadin_unit)}</div>
                        <div class="text-muted" style="font-size: 0.68rem;">${escapeOfficerExcelHtml(costParts.join(' | ') || '-')}</div>
                    </td>
                    <td>${escapeOfficerExcelHtml(item.destination_location || '-')}</td>
                    <td style="max-width: 200px;"><div class="text-truncate" title="${escapeOfficerExcelHtml(stText)}">${escapeOfficerExcelHtml(stText)}</div></td>
                    <td class="text-center">${statusBadge}</td>
                `;
                tbody.appendChild(tr);
            });

            countBadge.textContent = `${rows.length} Baris Terbaca`;
            previewContainer.classList.remove('d-none');

            if (data.unmatched_count > 0) {
                alertBox.className = 'mt-2.5 alert alert-warning p-2.5 small mb-0';
                alertBox.innerHTML = `<i class="bi bi-exclamation-triangle-fill me-1"></i> ${escapeOfficerExcelHtml(data.message)}`;
            } else {
                alertBox.className = 'mt-2.5 alert alert-success p-2.5 small mb-0';
                alertBox.innerHTML = `<i class="bi bi-check-circle-fill text-success me-1"></i> ${escapeOfficerExcelHtml(data.message)}`;
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-eye-fill me-1"></i> Baca &amp; Pratinjau';
            alertBox.className = 'mt-2.5 alert alert-danger p-2.5 small mb-0';
            alertBox.innerHTML = `<i class="bi bi-x-circle-fill text-danger me-1"></i> ${escapeOfficerExcelHtml(err.message)}`;
        });
    }

    document.getElementById('importScheduleOfficersExcelForm')?.addEventListener('submit', function() {
        const btn = document.getElementById('btnSubmitImportScheduleOfficers');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...';
        }
    });

    function syncShowScheduleStatusFromDates() {
        const startEl = document.getElementById('show_edit_start');
        const endEl = document.getElementById('show_edit_end');
        const statusEl = document.getElementById('show_edit_status');
        if (!startEl || !statusEl || !startEl.value || statusEl.value === 'cancelled') return;

        const now = new Date();
        const todayStr = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
        const startDate = startEl.value.substring(0, 10);
        const endDate = (endEl && endEl.value) ? endEl.value.substring(0, 10) : startDate;

        if (todayStr < startDate) {
            statusEl.value = 'scheduled';
        } else if (todayStr <= endDate) {
            statusEl.value = 'in_progress';
        } else {
            statusEl.value = 'completed';
        }
    }
</script>
@include('admin.schedules._perjadin_cost_js')
@endpush
