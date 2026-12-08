@php
    $prefix = $prefix ?? 'adm_edit';
    $showPpk = $showPpk ?? false;
    $tbodyId = $prefix . '_expense_list';
    $totalId = $prefix . '_expense_total';
    $terbilangId = $prefix . '_expense_terbilang';
@endphp

<!-- Daftar Pengeluaran Riil (Admin) -->
<div class="card mb-3 border border-success">
    <div class="card-header bg-success-subtle text-success-emphasis py-2 px-3 fw-bold small d-flex justify-content-between align-items-center">
        <span><i class="bi bi-receipt me-1"></i> DAFTAR PENGELUARAN RIIL</span>
        <button type="button" class="btn btn-xs btn-success py-0.5 px-2" style="font-size: 0.72rem;" onclick="addExpenseRow('{{ $tbodyId }}', '{{ $totalId }}', '{{ $terbilangId }}')">
            <i class="bi bi-plus-lg me-1"></i> Tambah Baris Biaya
        </button>
    </div>
    <div class="card-body p-3">
        <div class="table-responsive mb-2">
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead class="table-light text-center small">
                    <tr>
                        <th style="width: 45px;">No</th>
                        <th>Perincian Biaya</th>
                        <th style="width: 170px;">Jumlah (Rp)</th>
                        <th style="width: 42px;"></th>
                    </tr>
                </thead>
                <tbody id="{{ $tbodyId }}"></tbody>
                <tfoot>
                    <tr class="table-light">
                        <th colspan="2" class="text-center small">
                            JUMLAH (<span id="{{ $terbilangId }}" class="fst-italic fw-semibold text-success">Nol Rupiah</span>)
                        </th>
                        <th class="text-end font-monospace text-dark" id="{{ $totalId }}">Rp. 0,-</th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Pratinjau Bukti Nota / Kuitansi dari Petugas (Hanya Lihat di Admin, Unggah Hanya di Sisi Petugas) -->
        <div id="{{ $prefix }}_receipt_box" class="rounded border border-secondary-subtle overflow-hidden mt-2" data-has-receipt="0">
            <div id="{{ $prefix }}_receipt_header" class="py-1.5 px-3 fw-bold small d-flex flex-wrap justify-content-between align-items-center gap-1 bg-light text-secondary">
                <span><i class="bi bi-file-earmark-image me-1"></i> BUKTI NOTA / KUITANSI PENGELUARAN PETUGAS (BIAYA TRANSLOK &gt; Rp 170.000 WAJIB)</span>
                <span id="{{ $prefix }}_receipt_badge" class="badge bg-secondary rounded-pill" style="font-size: 0.68rem;">Opsional (&le; 170rb)</span>
            </div>
            <div class="p-2.5 bg-white">
                <div id="{{ $prefix }}_receipt_alert" class="alert alert-danger py-2 px-2.5 small mb-2 d-none d-flex align-items-center gap-1.5" style="font-size: 0.76rem;">
                    <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
                    <span>Biaya translok melebihi <strong>Rp 170.000</strong>, tetapi Petugas belum melampirkan bukti nota/kuitansi. Minta petugas mengunggah nota sebelum laporan dapat di-ACC!</span>
                </div>

                <div id="{{ $prefix }}_receipt_existing" class="d-none">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-2 rounded bg-success-subtle border border-success-subtle small mb-2">
                        <span class="text-success-emphasis fw-semibold">
                            <i class="bi bi-file-earmark-check-fill me-1"></i> Bukti Nota / Kuitansi Diunggah Petugas
                        </span>
                        <a id="{{ $prefix }}_receipt_existing_link" href="#" target="_blank" class="btn btn-xs btn-success py-0.5 px-2.5 text-white" style="font-size: 0.72rem;">
                            <i class="bi bi-box-arrow-up-right me-1"></i> Buka Penuh
                        </a>
                    </div>
                    <div id="{{ $prefix }}_receipt_preview_wrap" class="text-center p-2 rounded border bg-light">
                        <a id="{{ $prefix }}_receipt_preview_anchor" href="#" target="_blank" title="Klik untuk memperbesar gambar nota">
                            <img id="{{ $prefix }}_receipt_existing_img" src="" alt="Bukti Nota Pengeluaran" class="img-fluid rounded shadow-sm d-none" style="max-height: 220px; object-fit: contain;">
                        </a>
                        <div id="{{ $prefix }}_receipt_pdf_badge" class="py-2 d-none">
                            <i class="bi bi-file-earmark-pdf-fill text-danger fs-3 d-block mb-1"></i>
                            <span class="small text-muted">Berkas PDF Bukti Nota terlampir. Klik <strong>Buka Penuh</strong> di atas untuk melihat.</span>
                        </div>
                    </div>
                </div>

                <div id="{{ $prefix }}_receipt_empty" class="text-muted small fst-italic py-1">
                    <i class="bi bi-info-circle me-1"></i> Petugas belum mengunggah bukti nota / kuitansi (hanya dapat diunggah oleh petugas).
                </div>
            </div>
        </div>

        @if($showPpk)
            <div class="mb-2 p-2 rounded-2 bg-light border border-primary-subtle shadow-sm mt-2.5">
                <label class="form-label small fw-bold text-primary mb-1 d-flex align-items-center justify-content-between">
                    <span><i class="bi bi-person-check-fill me-1"></i> PILIH PEGAWAI PPK (PENANDATANGAN)</span>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill fw-normal" style="font-size: 0.65rem;">Otomatis Nama &amp; NIP</span>
                </label>
                <select id="{{ $prefix }}_ppk_select" class="form-select form-select-sm" onchange="onAdminReportPpkSelected(this)">
                    <option value="">-- Pilih Pegawai BPS atau Ketik Manual --</option>
                    @foreach((\App\Models\User::getPegawaiSigners()) as $p)
                        <option value="{{ $p['name'] }}" data-name="{{ $p['name'] }}" data-nip="{{ $p['nip'] }}">
                            {{ $p['name'] }} {{ $p['nip'] ? '('.$p['nip'].')' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="row g-2 mt-1">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Pejabat Pembuat Komitmen (Menyetujui)</label>
                    <input type="text" id="{{ $prefix }}_ppk_name" name="ppk_name" class="form-control form-control-sm">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">NIP Pejabat Pembuat Komitmen</label>
                    <input type="text" id="{{ $prefix }}_ppk_nip" name="ppk_nip" class="form-control form-control-sm font-monospace">
                </div>
            </div>
        @endif
    </div>
</div>
