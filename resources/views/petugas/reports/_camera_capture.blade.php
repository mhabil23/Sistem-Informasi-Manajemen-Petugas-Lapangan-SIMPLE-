<div class="card mb-3 border border-primary-subtle rounded-3">
    <div class="card-header bg-light py-2 px-3 fw-bold text-dark small d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>
            <i class="bi bi-camera-fill text-primary me-1"></i> DOKUMENTASI FOTO LAPANGAN (KAMERA LANGSUNG / UNGGAH GALERI)
        </span>
        <div class="d-flex align-items-center gap-1.5 flex-wrap">
            <span class="badge bg-danger text-white rounded-pill px-2.5 py-1" style="font-size: 0.72rem;">
                <i class="bi bi-asterisk me-0.5"></i> Wajib Minimal 1 Foto
            </span>
            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1" style="font-size: 0.72rem;">
                <i class="bi bi-check2-circle me-1"></i> Kamera &amp; Galeri
            </span>
        </div>
    </div>
    <div class="card-body p-3">
        @if(!empty($showExisting))
            <div id="{{ $prefix }}_existing_photos_box" class="mb-3 d-none">
                <div class="small fw-semibold text-secondary mb-2">
                    <i class="bi bi-images text-primary me-1"></i> Foto Dokumentasi Tersimpan Sebelumnya:
                </div>
                <div id="{{ $prefix }}_existing_photos_list" class="row g-2"></div>
            </div>
        @endif

        <!-- Alert Ketentuan Foto Dokumentasi & Toleransi Unggah Galeri -->
        <div class="alert alert-warning py-2.5 px-3 mb-3 small border-warning border-opacity-50 rounded-3">
            <div class="d-flex align-items-start gap-2">
                <i class="bi bi-exclamation-triangle-fill text-warning fs-5 flex-shrink-0 mt-0.5"></i>
                <div>
                    <strong class="text-dark d-block mb-1">Ketentuan Wajib Dokumentasi Foto Lapangan:</strong>
                    <div class="text-secondary" style="line-height: 1.45;">
                        1. <strong>Wajib minimal 1 foto</strong> untuk setiap laporan perjalanan dinas.<br>
                        2. <strong>Boleh ambil langsung dari kamera</strong> atau <strong>unggah dari galeri</strong> (bagi petugas yang mendata hari ini namun baru menginput laporan keesokan harinya).<br>
                        3. <strong class="text-danger">Penting:</strong> Foto dari galeri <u>wajib memiliki cap waktu (watermark/timestamp)</u> dan <u>bertanggal sama dengan pelaksanaan perjalanan dinas</u>.
                    </div>
                </div>
            </div>
        </div>

        <!-- Bar Telemetry Real-Time (untuk Kamera Langsung) -->
        <div class="p-2.5 bg-light border rounded-3 mb-3">
            <div class="row g-2 align-items-center small">
                <div class="col-md-5">
                    <div class="text-muted" style="font-size: 0.72rem;">WAKTU REAL-TIME:</div>
                    <div id="{{ $prefix }}_live_clock_text" class="fw-bold text-dark font-monospace">Memuat jam...</div>
                </div>
                <div class="col-md-7">
                    <div class="text-muted" style="font-size: 0.72rem;">PELACAKAN LOKASI GPS REAL-TIME:</div>
                    <div class="d-flex flex-wrap align-items-center gap-1.5">
                        <span id="{{ $prefix }}_gps_badge" class="badge bg-warning text-dark rounded-pill">
                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true" style="width: 0.75rem; height: 0.75rem;"></span> Mencari sinyal GPS...
                        </span>
                        <span id="{{ $prefix }}_gps_address_text" class="text-secondary text-truncate" style="max-width: 100%;"></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kontrol Pilihan: Kamera Langsung atau Unggah Galeri -->
        <div class="d-flex flex-wrap gap-2 mb-3">
            <button type="button" id="{{ $prefix }}_btn_start_cam" class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm" onclick="perjadinCamera.start('{{ $prefix }}')">
                <i class="bi bi-camera-video me-1"></i> Buka Kamera Langsung
            </button>
            <button type="button" id="{{ $prefix }}_btn_gallery" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold shadow-sm" onclick="triggerGalleryUpload('{{ $prefix }}')">
                <i class="bi bi-images me-1"></i> Unggah dari Galeri
            </button>
            <button type="button" id="{{ $prefix }}_btn_switch_cam" class="btn btn-sm btn-outline-secondary rounded-pill d-none" onclick="perjadinCamera.switchFacing('{{ $prefix }}')">
                <i class="bi bi-arrow-repeat me-1"></i> Ganti Kamera (Depan/Belakang)
            </button>
            <button type="button" id="{{ $prefix }}_btn_refresh_gps" class="btn btn-sm btn-outline-info rounded-pill" onclick="perjadinCamera.refreshGps('{{ $prefix }}')">
                <i class="bi bi-geo-alt me-1"></i> Perbarui GPS
            </button>
        </div>

        <!-- Hidden File Input untuk Unggah Galeri -->
        <input type="file" id="{{ $prefix }}_gallery_input" accept="image/png,image/jpeg,image/jpg,image/webp" multiple class="d-none" onchange="handleGalleryFilesSelected('{{ $prefix }}', this)">

        <!-- Viewfinder Kamera Langsung -->
        <div class="position-relative bg-dark rounded-3 overflow-hidden mb-3 text-center" style="min-height: 220px;">
            <div id="{{ $prefix }}_cam_placeholder" class="d-flex flex-column align-items-center justify-content-center text-white p-4" style="min-height: 220px;">
                <i class="bi bi-camera display-5 text-info mb-2"></i>
                <div id="{{ $prefix }}_cam_status_msg" class="small text-light mb-2">Kamera siap diaktifkan untuk mengambil dokumentasi real-time di lapangan.</div>
                <div class="d-flex flex-wrap gap-2 justify-content-center">
                    <button type="button" class="btn btn-sm btn-info text-dark fw-semibold rounded-pill px-3 shadow-sm" onclick="perjadinCamera.start('{{ $prefix }}')">
                        <i class="bi bi-power me-1"></i> Buka Kamera &amp; Lacak GPS
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-light rounded-pill px-3" onclick="triggerGalleryUpload('{{ $prefix }}')">
                        <i class="bi bi-folder2-open me-1"></i> Pilih dari Galeri Foto
                    </button>
                </div>
            </div>

            <video id="{{ $prefix }}_cam_video" autoplay playsinline muted class="w-100 d-none" style="max-height: 360px; object-fit: cover; display: block;"></video>

            <!-- Live HUD Watermark Preview -->
            <div id="{{ $prefix }}_cam_hud" class="position-absolute bottom-0 start-0 end-0 text-start text-white px-3 py-2 d-none" style="background: rgba(0, 0, 0, 0.65); font-size: 0.74rem; line-height: 1.35;">
                <div class="fw-bold text-warning" id="{{ $prefix }}_hud_loc">Lokasi: Mendeteksi...</div>
                <div class="font-monospace" id="{{ $prefix }}_hud_coords">GPS: Menunggu koordinat...</div>
                <div class="font-monospace" id="{{ $prefix }}_hud_time">-</div>
            </div>
        </div>

        <!-- Tombol Jepret Kamera Langsung -->
        <div id="{{ $prefix }}_snap_wrapper" class="d-grid mb-3 d-none">
            <button type="button" id="{{ $prefix }}_btn_snap" class="btn btn-success fw-bold py-2 rounded-pill shadow-sm" onclick="perjadinCamera.capture('{{ $prefix }}')">
                <i class="bi bi-camera-fill me-1"></i> Ambil Foto Kamera Sekarang
            </button>
        </div>

        <!-- Hasil Foto Dokumentasi Terlampir -->
        <div>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <label class="form-label small fw-semibold text-secondary mb-0">
                    <i class="bi bi-images text-primary me-1"></i> Foto Dokumentasi Terlampir (Kamera / Galeri Bertimestamp):
                </label>
                <span id="{{ $prefix }}_captured_count" class="badge bg-secondary-subtle text-dark border rounded-pill">0 Foto Terlampir</span>
            </div>
            <div id="{{ $prefix }}_captured_empty" class="border border-dashed border-danger-subtle rounded-3 p-3 text-center text-muted small bg-light">
                <i class="bi bi-exclamation-circle text-danger me-1"></i> Belum ada foto dokumentasi yang dilampirkan. <strong>Wajib minimal 1 foto kegiatan lapangan</strong>.
            </div>
            <div id="{{ $prefix }}_captured_grid" class="row g-2"></div>
            <div id="{{ $prefix }}_captured_inputs"></div>
        </div>
    </div>
</div>
