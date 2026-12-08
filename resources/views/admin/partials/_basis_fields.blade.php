@php
    $mode = $mode ?? 'st';
    $isSkMode = ($mode === 'sk');
@endphp
<div class="card mb-3 border border-primary-subtle">
    <div class="card-header bg-light py-2 px-3 fw-bold text-dark small d-flex justify-content-between align-items-center">
        <span><i class="bi bi-file-earmark-text text-primary me-1"></i> B. DASAR PELAKSANAAN (LAPORAN &amp; PENGELUARAN RIIL)</span>
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Diisi Role Admin</span>
    </div>
    <div class="card-body p-3">
        <div class="mb-3">
            <label class="form-label small fw-semibold text-secondary">1. DIPA Satuan Kerja @if(!empty($required)) <span class="text-danger">*</span> @endif</label>
            <textarea id="{{ $prefix }}_basis_dipa" name="basis_dipa" class="form-control" rows="2" @if(!empty($required)) required @endif>{{ $defaults['basis_dipa'] ?? '' }}</textarea>
        </div>

        @if($isSkMode)
            <div class="row g-3 mb-2">
                <div class="col-md-7">
                    <label class="form-label small fw-semibold text-secondary" for="{{ $prefix }}_sk_number">2a. Nomor Surat Keputusan @if(!empty($required)) <span class="text-danger">*</span> @endif</label>
                    <input type="text" id="{{ $prefix }}_sk_number" name="sk_number" class="form-control" maxlength="150" value="{{ $defaults['sk_number'] ?? '' }}" placeholder="Contoh: B-1812/74080/HM.300/2026" @if(!empty($required)) required @endif>
                </div>
                <div class="col-md-5">
                    <label class="form-label small fw-semibold text-secondary" for="{{ $prefix }}_sk_date">2b. Tanggal Surat Keputusan @if(!empty($required)) <span class="text-danger">*</span> @endif</label>
                    <input type="date" id="{{ $prefix }}_sk_date" name="sk_date" class="form-control" value="{{ $defaults['sk_date'] ?? '' }}" @if(!empty($required)) required @endif>
                </div>
            </div>
            <div class="mb-2">
                <label class="form-label small fw-semibold text-secondary" for="{{ $prefix }}_sk_subject">Perihal Surat Keputusan @if(!empty($required)) <span class="text-danger">*</span> @endif</label>
                <textarea id="{{ $prefix }}_sk_subject" name="sk_subject" class="form-control" rows="2" maxlength="1000" placeholder="Tuliskan perihal Surat Keputusan..." @if(!empty($required)) required @endif>{{ $defaults['sk_subject'] ?? '' }}</textarea>
            </div>
            <div class="mb-2">
                <label class="form-label small fw-semibold text-secondary" for="{{ $prefix }}_sk_document_link">2c. Link Surat Keputusan</label>
                <div class="input-group">
                    <span class="input-group-text bg-white text-primary">
                        <i class="bi bi-link-45deg"></i>
                    </span>
                    <input type="text" id="{{ $prefix }}_sk_document_link" name="sk_document_link" class="form-control" maxlength="500" value="{{ $defaults['sk_document_link'] ?? '' }}" placeholder="https://drive.google.com/..." oninput="syncBasisSkLinkPreview('{{ $prefix }}')">
                    <a id="{{ $prefix }}_sk_link_preview" href="#" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary d-none" title="Buka Dokumen Surat Keputusan">
                        <i class="bi bi-box-arrow-up-right"></i>
                    </a>
                </div>
                <div class="form-text small" style="font-size: 0.72rem;">
                    Tautan dokumen Surat Keputusan (mis. Google Drive) untuk referensi admin &amp; petugas.
                </div>
            </div>
            <div>
                <label class="form-label small fw-semibold text-secondary" for="{{ $prefix }}_kode_MAK">3. Kode MAK</label>
                <div class="input-group">
                    <span class="input-group-text bg-white text-primary">
                        <i class="bi bi-upc-scan"></i>
                    </span>
                    <input type="text" id="{{ $prefix }}_kode_MAK" name="kode_MAK" class="form-control font-monospace" maxlength="100" value="{{ $defaults['kode_MAK'] ?? '' }}" placeholder="Contoh: 054.01.GG.2902.BMA.006.532.524113">
                </div>
                <div class="form-text small" style="font-size: 0.72rem;">
                    Kode Mata Anggaran Kegiatan (MAK) khusus agenda jadwal ini untuk ditarik ke Kuitansi Perjadin.
                </div>
            </div>
        @else
            <div class="row g-3 mb-2">
                <div class="col-md-7">
                    <label class="form-label small fw-semibold text-secondary">2a. Nomor Surat Tugas @if(!empty($required)) <span class="text-danger">*</span> @endif</label>
                    <input type="text" id="{{ $prefix }}_st_number" name="st_number" class="form-control" value="{{ $defaults['st_number'] ?? '' }}" oninput="syncAdminBasisSt('{{ $prefix }}')" @if(!empty($required)) required @endif>
                </div>
                <div class="col-md-5">
                    <label class="form-label small fw-semibold text-secondary">2b. Tanggal Surat Tugas @if(!empty($required)) <span class="text-danger">*</span> @endif</label>
                    <input type="date" id="{{ $prefix }}_st_date" name="st_date" class="form-control" value="{{ $defaults['st_date'] ?? '' }}" oninput="syncAdminBasisSt('{{ $prefix }}')" @if(!empty($required)) required @endif>
                </div>
            </div>
            <div>
                <label class="form-label small fw-semibold text-secondary">Teks Lengkap Dasar Surat Tugas (Otomatis Terbentuk)</label>
                <textarea id="{{ $prefix }}_basis_st" name="basis_st" class="form-control" rows="2">{{ $defaults['basis_st'] ?? '' }}</textarea>
            </div>
        @endif
    </div>
</div>

@once
@push('scripts')
<script>
    function syncAdminBasisSt(prefix) {
        const numEl = document.getElementById(prefix + '_st_number');
        const dateEl = document.getElementById(prefix + '_st_date');
        const outEl = document.getElementById(prefix + '_basis_st');
        if (!outEl) return;

        const months = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];

        const num = (numEl && numEl.value.trim()) ? numEl.value.trim() : '-';
        let dateFormatted = '-';
        if (dateEl && dateEl.value) {
            const parts = dateEl.value.substring(0, 10).split('-');
            if (parts.length === 3) {
                const m = parseInt(parts[1], 10) - 1;
                const d = parseInt(parts[2], 10);
                if (!isNaN(d) && m >= 0 && m <= 11) {
                    dateFormatted = `${d} ${months[m]} ${parts[0]}`;
                }
            }
        }
        outEl.value = `Surat Tugas Kepala Badan Pusat Statistik Kabupaten Kolaka Utara Nomor ${num} Tanggal ${dateFormatted}.`;
    }

    function syncBasisSkLinkPreview(prefix) {
        const inp = document.getElementById(prefix + '_sk_document_link');
        const btn = document.getElementById(prefix + '_sk_link_preview');
        if (!inp || !btn) return;
        const val = (inp.value || '').trim();
        if (/^https?:\/\//i.test(val)) {
            btn.href = val;
            btn.classList.remove('d-none');
        } else {
            btn.href = '#';
            btn.classList.add('d-none');
        }
    }
</script>
@endpush
@endonce
