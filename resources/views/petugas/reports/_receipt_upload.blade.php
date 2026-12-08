@php $prefix = $prefix ?? 'create'; @endphp

<!-- Bukti Nota / Kuitansi Pengeluaran -->
<div id="{{ $prefix }}_receipt_card" class="card mb-3 border border-success">
    <div class="card-body p-3">
        <label class="form-label fw-bold text-dark small mb-1.5 d-flex align-items-center gap-1.5" for="{{ $prefix }}_expense_receipt_input">
            <i class="bi bi-receipt text-success"></i> Bukti Nota / Kuitansi Pengeluaran (Opsional, wajib jika Biaya Translok &gt; Rp 170.000)
        </label>
        <div id="{{ $prefix }}_receipt_alert" class="alert alert-danger py-2 px-2.5 small mb-2 d-none d-flex align-items-center gap-1.5" style="font-size: 0.76rem;">
            <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
            <span>Biaya translok laporan ini melebihi <strong>Rp 170.000</strong>. Wajib melampirkan bukti nota/kuitansi agar dapat di-ACC Admin.</span>
        </div>
        <div id="{{ $prefix }}_receipt_existing" class="mb-2 d-none">
            <div class="d-flex align-items-center justify-content-between p-2 rounded bg-success-subtle border border-success-subtle small">
                <span class="text-success-emphasis fw-semibold"><i class="bi bi-file-earmark-check-fill me-1"></i> Bukti Nota / Kuitansi Tersimpan</span>
                <a id="{{ $prefix }}_receipt_existing_link" href="#" target="_blank" class="btn btn-xs btn-outline-success py-0 px-2" style="font-size: 0.72rem;">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Lihat Nota
                </a>
            </div>
        </div>
        <input type="file" name="expense_receipt" id="{{ $prefix }}_expense_receipt_input" class="form-control form-control-sm" accept="image/*,.pdf">
        <div class="form-text text-muted mt-1.5 mb-0" style="font-size: 0.75rem;">
            Daftar Pengeluaran Riil diisi oleh Admin. Unggah nota di sini bila Anda sudah memegang bukti pembayaran translok &gt; Rp 170.000.
        </div>
    </div>
</div>
