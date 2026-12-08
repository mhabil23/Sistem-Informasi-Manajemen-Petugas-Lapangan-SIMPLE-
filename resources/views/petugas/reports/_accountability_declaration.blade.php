<!-- Pernyataan Pertanggungjawaban Akhir (Wajib diaktifkan saat mengajukan) -->
<div id="{{ $prefix }}_declaration_card" class="card mt-3 mb-0 border border-primary bg-primary bg-opacity-10">
    <div class="card-body p-3">
        <div class="form-check form-switch mb-0">
            <input class="form-check-input"
                   type="checkbox"
                   name="accountability_confirmed"
                   value="1"
                   id="{{ $prefix }}_accountability_confirmed"
                   onchange="onDeclarationToggleChange('{{ $prefix }}')"
                   required>
            <label class="form-check-label fw-bold text-dark small" for="{{ $prefix }}_accountability_confirmed" style="line-height: 1.45;">
                Menyatakan bahwa dokumen pertanggungjawaban dan rincian biaya yang diajukan adalah benar serta sah.
                <span class="text-danger {{ $prefix }}-declaration-required-mark">*</span>
            </label>
        </div>
        <div class="small text-muted mt-1" style="font-size: 0.72rem;">
            <i class="bi bi-shield-check text-primary me-1"></i> Aktifkan tombol persetujuan di atas untuk mengonfirmasi kebenaran dokumen sebelum mengajukan laporan.
        </div>
    </div>
</div>
