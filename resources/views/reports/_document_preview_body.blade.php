                <style>
                    .preview-a4-sheet {
                        box-sizing: border-box;
                        width: 100%;
                        max-width: 210mm;
                        font-family: Arial, Helvetica, sans-serif;
                        color: #000;
                        line-height: 1.45;
                        padding: 1.25rem;
                    }
                    @media (min-width: 768px) {
                        .preview-a4-sheet {
                            min-height: 297mm;
                            padding: 1.5cm 2cm 1.8cm 2cm;
                        }
                    }
                </style>

                <!-- Catatan Evaluasi Admin jika ada -->
                <div id="det_admin_notes_box" class="alert alert-warning border-warning p-3 mb-3 d-none">
                    <div class="fw-bold small text-dark mb-1">
                        <i class="fa-solid fa-triangle-exclamation text-warning me-1"></i> Catatan Evaluasi Administrator:
                    </div>
                    <div id="det_admin_notes_text" class="small text-secondary"></div>
                </div>

                <!-- Simulation of Official Document Paper -->
                <div class="bg-white preview-a4-sheet rounded shadow-sm border mx-auto mb-4">
                    @include('reports._kop_surat')

                    <!-- JUDUL DOKUMEN -->
                    <div class="text-center my-3">
                        <h5 class="fw-bold text-decoration-underline mb-0 text-dark" style="font-size: 12pt;">Laporan Perjalanan Dinas</h5>
                    </div>

                    <!-- A. YANG MELAKUKAN PERJALANAN DINAS -->
                    <div class="fw-bold mb-1 mt-3" style="font-size: 10.5pt;">A. Yang Melakukan Perjalanan Dinas</div>
                    <table class="table table-borderless table-sm mb-2 ms-3" style="font-size: 10.5pt; width: auto;">
                        <tr>
                            <td style="width: 170px; padding: 2px 0;">Nama</td>
                            <td style="width: 15px; padding: 2px 0;">:</td>
                            <td class="fw-semibold text-dark" id="det_officer_name" style="padding: 2px 0;">-</td>
                        </tr>
                        <tr>
                            <td style="padding: 2px 0;" id="det_label_id">NIK</td>
                            <td style="padding: 2px 0;">:</td>
                            <td id="det_officer_nip" style="padding: 2px 0;">-</td>
                        </tr>
                        <tr>
                            <td style="padding: 2px 0;">Pangkat/Golongan</td>
                            <td style="padding: 2px 0;">:</td>
                            <td id="det_officer_rank" style="padding: 2px 0;">-</td>
                        </tr>
                        <tr>
                            <td style="padding: 2px 0;">Jabatan</td>
                            <td style="padding: 2px 0;">:</td>
                            <td id="det_officer_position" style="padding: 2px 0;">-</td>
                        </tr>
                    </table>

                    <!-- B. DASAR PELAKSANAAN -->
                    <div class="fw-bold mb-1 mt-2" style="font-size: 10.5pt;">B. Dasar Pelaksanaan</div>
                    <ol class="ms-3 mb-2" style="font-size: 10.5pt; padding-left: 20px;">
                        <li id="det_basis_dipa" class="mb-1 text-justify">-</li>
                        <li id="det_basis_st" class="text-justify">-</li>
                    </ol>

                    <!-- C. TUJUAN PERJALANAN DINAS -->
                    <div class="fw-bold mb-1 mt-2" style="font-size: 10.5pt;">C. Tujuan Perjalanan Dinas</div>
                    <div id="det_destination_purpose" class="ms-3 mb-2 text-justify" style="font-size: 10.5pt;">-</div>

                    <!-- D. WAKTU PERJALANAN DINAS -->
                    <div class="fw-bold mb-1 mt-2" style="font-size: 10.5pt;">D. Waktu Perjalanan Dinas</div>
                    <div id="det_duration_info" class="ms-3 mb-2" style="font-size: 10.5pt;">-</div>

                    <!-- E. HASIL PERJALANAN DINAS -->
                    <div class="fw-bold mb-1 mt-2" style="font-size: 10.5pt;">E. Hasil Perjalanan Dinas</div>
                    <div id="det_work_description" class="ms-3 mb-2 text-justify" style="font-size: 10.5pt; white-space: pre-line;">-</div>
                    <div id="det_obstacles_box" class="ms-3 mb-2 d-none" style="font-size: 10.5pt;">
                        <div class="fw-bold">Kendala :</div>
                        <div id="det_obstacles" class="ms-2" style="white-space: pre-line;"></div>
                    </div>
                    <div id="det_solutions_box" class="ms-3 mb-3 d-none" style="font-size: 10.5pt;">
                        <div class="fw-bold">Solusi :</div>
                        <div id="det_solutions" class="ms-2" style="white-space: pre-line;"></div>
                    </div>

                    <!-- F. SARAN DAN REKOMENDASI / TINDAK LANJUT -->
                    <div class="fw-bold mb-1 mt-2" style="font-size: 10.5pt;">F. Saran dan Rekomendasi / Tindak Lanjut</div>
                    <div id="det_recommendations" class="ms-3 mb-3 text-justify" style="font-size: 10.5pt; white-space: pre-line;">-</div>

                    <!-- TANDA TANGAN -->
                    <div class="row mt-4 pt-2">
                        <div class="col-6"></div>
                        <div class="col-6 text-center" style="font-size: 10.5pt;">
                            <div id="det_signing_place_date">Lasusua, -</div>
                            <div>Pelaksana Perjalanan Dinas,</div>
                            <div id="det_sign_img_container" style="min-height: 65px; display: flex; align-items: center; justify-content: center; margin: 4px 0;">
                                <!-- Signature img or space -->
                            </div>
                            <div class="fw-bold text-dark" id="det_sign_name">-</div>
                            <div style="font-size: 9.5pt;" id="det_sign_nip"></div>
                        </div>
                    </div>
                </div>

                <!-- Simulation of Document Page: Foto Dokumentasi (Lembaran Baru) -->
                <div id="det_docs_paper" class="bg-white preview-a4-sheet rounded shadow-sm border mx-auto mb-4 d-none">
                    @include('reports._kop_surat')
                    <div id="det_attachments_container" class="row g-3 justify-content-center pt-2"></div>
                </div>

                <!-- Simulation of Document 2: Daftar Pengeluaran Riil (Tanpa Kop Surat) -->
                <div id="det_dpr_paper" class="bg-white preview-a4-sheet rounded shadow-sm border mx-auto mb-4">
                    <div class="text-center mb-4">
                        <h5 class="fw-bold mb-0 text-dark" style="font-size: 12pt;">Daftar Pengeluaran Riil</h5>
                    </div>

                    <table class="table table-borderless table-sm mb-3" style="font-size: 10.5pt; width: auto;">
                        <tr>
                            <td style="width: 210px; padding: 2px 0;">Yang bertanda tangan dibawah ini</td>
                            <td style="width: 15px; padding: 2px 0;">:</td>
                            <td></td>
                        </tr>
                        <tr><td colspan="3" style="height: 6px; padding: 0;"></td></tr>
                        <tr>
                            <td style="padding: 2px 0;">Nama</td>
                            <td style="padding: 2px 0;">:</td>
                            <td class="fw-semibold text-dark" id="dpr_officer_name" style="padding: 2px 0;">-</td>
                        </tr>
                        <tr>
                            <td style="padding: 2px 0;">NIK</td>
                            <td style="padding: 2px 0;">:</td>
                            <td id="dpr_officer_nik" style="padding: 2px 0;">-</td>
                        </tr>
                        <tr>
                            <td style="padding: 2px 0;">Jabatan</td>
                            <td style="padding: 2px 0;">:</td>
                            <td id="dpr_officer_position" style="padding: 2px 0;">-</td>
                        </tr>
                    </table>

                    <p style="text-align: justify; font-size: 10.5pt; margin-bottom: 14px;">
                        berdasarkan <span id="dpr_st_text">Surat Tugas</span>, dengan ini kami menyatakan dengan sesungguhnya bahwa :
                    </p>

                    <div style="font-size: 10.5pt; margin-bottom: 10px;">
                        1.&nbsp;&nbsp;Biaya transport pegawai di bawah ini yang tidak dapat diperoleh bukti-bukti pengeluarannya, meliputi:
                    </div>

                    <div class="table-responsive mb-3">
                        <table class="table table-bordered border-dark table-sm mb-0" style="font-size: 10pt; border-color: #000 !important;">
                            <thead class="text-center align-middle" style="border-color: #000;">
                                <tr>
                                    <th style="width: 45px; font-weight: normal; border-color: #000;">No</th>
                                    <th style="font-weight: normal; border-color: #000;">Perincian Biaya</th>
                                    <th style="width: 165px; font-weight: normal; border-color: #000;">Jumlah (Rp)</th>
                                </tr>
                                <tr>
                                    <td style="font-size: 9pt; border-color: #000; padding: 2px;">(1)</td>
                                    <td style="font-size: 9pt; border-color: #000; padding: 2px;">(2)</td>
                                    <td style="font-size: 9pt; border-color: #000; padding: 2px;">(3)</td>
                                </tr>
                            </thead>
                            <tbody id="dpr_expense_tbody" style="border-color: #000;"></tbody>
                            <tfoot style="border-color: #000;">
                                <tr>
                                    <td colspan="2" class="text-center fw-bold" style="border-color: #000;">JUMLAH</td>
                                    <td rowspan="2" id="dpr_total_amount" class="text-center align-middle fw-bold" style="border-color: #000;">Rp. 0,-</td>
                                </tr>
                                <tr>
                                    <td colspan="2" class="text-center fw-bold fst-italic" style="border-color: #000;">
                                        (<span id="dpr_total_terbilang">Nol Rupiah</span>)
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div style="font-size: 10.5pt; text-align: justify; margin-bottom: 12px;">
                        2.&nbsp;&nbsp;Jumlah uang tersebut pada angka 1 diatas benar-benar dikeluarkan untuk pelaksanaan perjalanan dinas dimaksud dan apabila di kemudian hari terdapat kelebihan atas pembayaran, kami bersedia untuk menyetorkan kelebihan tersebut ke Kas Negara.
                    </div>

                    <p style="font-size: 10.5pt; margin-left: 22px; margin-bottom: 24px;">
                        Demikian pernyataan ini kami buat dengan sebenarnya, untuk dipergunakan sebagaimana mestinya.
                    </p>

                    <div class="row mt-4" style="font-size: 10.5pt;">
                        <div class="col-6 text-center">
                            <div>Mengetahui/Menyetujui:</div>
                            <div>Pejabat Pembuat Komitmen</div>
                            <div>BPS Kabupaten Kolaka Utara</div>
                            <div style="height: 65px;"></div>
                            <div class="fw-bold text-decoration-underline text-dark" id="dpr_ppk_name">Hidayatullah, SE</div>
                            <div>NIP. <span id="dpr_ppk_nip">198510292011011009</span></div>
                        </div>
                        <div class="col-6 text-center">
                            <div id="dpr_signing_place_date">Lasusua, -</div>
                            <div>Pegawai</div>
                            <div>Yang melakukan perjalanan dinas,</div>
                            <div id="dpr_sign_img_container" style="min-height: 65px; display: flex; align-items: center; justify-content: center; margin: 4px 0;">
                                <!-- Signature img -->
                            </div>
                            <div class="fw-bold text-decoration-underline text-dark" id="dpr_sign_name">-</div>
                            <div id="dpr_sign_nip">-</div>
                        </div>
                    </div>
                </div>

                <!-- Simulation of Document 3: Rincian Biaya Perjalanan Dinas -->
                <div id="det_rb_paper" class="bg-white preview-a4-sheet rounded shadow-sm border mx-auto mb-4" style="font-size: 9.5pt;">
                    <div class="text-center mb-3">
                        <h6 class="fw-bold mb-0 text-dark text-uppercase" style="font-size: 11pt;">RINCIAN BIAYA PERJALANAN DINAS</h6>
                    </div>

                    <table class="table table-borderless table-sm mb-2" style="font-size: 9.5pt; width: auto;">
                        <tr>
                            <td style="width: 170px; padding: 1.5px 0;">Nomor Surat Tugas</td>
                            <td style="width: 15px; padding: 1.5px 0;">:</td>
                            <td id="rb_st_number" style="padding: 1.5px 0;">-</td>
                        </tr>
                        <tr>
                            <td style="padding: 1.5px 0;">Tanggal</td>
                            <td style="padding: 1.5px 0;">:</td>
                            <td id="rb_st_date" style="padding: 1.5px 0;">-</td>
                        </tr>
                        <tr>
                            <td style="padding: 1.5px 0;">Nama yang bertugas</td>
                            <td style="padding: 1.5px 0;">:</td>
                            <td class="fw-semibold text-dark" id="rb_officer_name" style="padding: 1.5px 0;">-</td>
                        </tr>
                        <tr>
                            <td style="padding: 1.5px 0;">Golongan / Pangkat</td>
                            <td style="padding: 1.5px 0;">:</td>
                            <td id="rb_rank_position" style="padding: 1.5px 0;">-</td>
                        </tr>
                        <tr>
                            <td style="padding: 1.5px 0;">Tempat tugas</td>
                            <td style="padding: 1.5px 0;">:</td>
                            <td id="rb_destination" style="padding: 1.5px 0;">-</td>
                        </tr>
                        <tr>
                            <td style="padding: 1.5px 0;">Lamanya tugas</td>
                            <td style="padding: 1.5px 0;">:</td>
                            <td id="rb_duration" style="padding: 1.5px 0;">-</td>
                        </tr>
                    </table>

                    <div class="table-responsive mb-2">
                        <table class="table table-bordered border-dark table-sm mb-0" style="font-size: 9.5pt; border-color: #000 !important; table-layout: fixed; width: 100%;">
                            <colgroup>
                                <col style="width: 7%;">
                                <col style="width: 53%;">
                                <col style="width: 20%;">
                                <col style="width: 20%;">
                            </colgroup>
                            <thead class="text-center align-middle" style="border-color: #000;">
                                <tr>
                                    <th style="border-color: #000;">No.</th>
                                    <th style="border-color: #000;">PERINCIAN BIAYA</th>
                                    <th style="border-color: #000;">JUMLAH (Rp)</th>
                                    <th style="border-color: #000;">KETERANGAN</th>
                                </tr>
                                <tr>
                                    <td style="font-size: 9pt; border-color: #000; padding: 2px;">(1)</td>
                                    <td style="font-size: 9pt; border-color: #000; padding: 2px;">(2)</td>
                                    <td style="font-size: 9pt; border-color: #000; padding: 2px;">(3)</td>
                                    <td style="font-size: 9pt; border-color: #000; padding: 2px;">(4)</td>
                                </tr>
                            </thead>
                            <tbody style="border-color: #000;">
                                <tr>
                                    <td class="text-center" style="border-color: #000;">1</td>
                                    <td style="border-color: #000;">Biaya Transport (P.P.)</td>
                                    <td class="text-end" id="rb_transport_amt" style="border-color: #000;">-</td>
                                    <td style="border-color: #000;"></td>
                                </tr>
                                <tr>
                                    <td class="text-center" style="border-color: #000;">2</td>
                                    <td id="rb_daily_label" style="border-color: #000;">Uang Harian</td>
                                    <td class="text-end" id="rb_daily_amt" style="border-color: #000;">-</td>
                                    <td style="border-color: #000;"></td>
                                </tr>
                                <tr>
                                    <td class="text-center" style="border-color: #000;">3</td>
                                    <td style="border-color: #000;">Biaya Penginapan</td>
                                    <td class="text-end" style="border-color: #000;">-</td>
                                    <td style="border-color: #000;"></td>
                                </tr>
                                <tr>
                                    <td class="text-center" style="border-color: #000;">4</td>
                                    <td style="border-color: #000;">Uang Representasi</td>
                                    <td class="text-end" style="border-color: #000;">-</td>
                                    <td style="border-color: #000;"></td>
                                </tr>
                                <tr>
                                    <td class="text-center" style="border-color: #000;">5</td>
                                    <td style="border-color: #000;">Pengeluaran Riil (Rincian terlampir)</td>
                                    <td class="text-end" style="border-color: #000;">-</td>
                                    <td style="border-color: #000;"></td>
                                </tr>
                                <tr>
                                    <td style="border-color: #000;"></td>
                                    <td class="text-end fw-bold" style="border-color: #000;">J U M L A H :</td>
                                    <td class="text-end fw-bold" id="rb_total_amt" style="border-color: #000;">0</td>
                                    <td style="border-color: #000;"></td>
                                </tr>
                                <tr>
                                    <td colspan="4" class="fw-bold fst-italic" id="rb_total_terbilang" style="border-color: #000;">Nol Rupiah</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <table class="table table-borderless table-sm mb-0 mt-2" style="font-size: 9.5pt; table-layout: fixed; width: 100%;">
                        <colgroup>
                            <col style="width: 7%;">
                            <col style="width: 53%;">
                            <col style="width: 40%;">
                        </colgroup>
                        <tr>
                            <td></td>
                            <td class="align-top" style="padding: 0 6px;">
                                <div>&nbsp;</div>
                                <div>Telah dibayar sejumlah</div>
                                <div id="rb_paid_amt">Rp0</div>
                                <div class="mt-2">Bendahara Pengeluaran</div>
                                <div style="height: 48px;"></div>
                                <div class="fw-bold text-dark" id="rb_treasurer_name">Nasrullah, A.Md.Stat.</div>
                                <div>NIP. <span id="rb_treasurer_nip">199406092022031007</span></div>
                            </td>
                            <td class="align-top" style="padding: 0 6px;">
                                <div id="rb_signing_place_date">Lasusua, -</div>
                                <div>Telah menerima jumlah uang sebesar</div>
                                <div id="rb_received_amt">Rp0</div>
                                <div class="mt-2">Yang Menerima</div>
                                <div id="rb_sign_img_container" style="min-height: 48px; display: flex; align-items: center; justify-content: flex-start; margin: 2px 0;"></div>
                                <div class="fw-bold text-dark" id="rb_sign_name">-</div>
                                <div id="rb_sign_nip">-</div>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="3" style="height: 12px;"></td>
                        </tr>
                        <tr>
                            <td></td>
                            <td class="align-top" style="padding: 0 6px;">
                                <div class="text-start fw-bold mb-2" style="font-size: 9.5pt;">PERHITUNGAN SPD RAMPUNG</div>
                                <table class="table table-borderless table-sm mb-0" style="font-size: 9.5pt; width: 100%;">
                                    <tr>
                                        <td style="width: 58%; padding: 1.5px 0;">Ditetapkan sejumlah</td>
                                        <td style="width: 14px; padding: 1.5px 0;">:</td>
                                        <td class="text-end" id="rb_rampung_amt" style="padding: 1.5px 0;">Rp 0</td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 1.5px 0;">Yang telah dibayar semula</td>
                                        <td style="padding: 1.5px 0;">:</td>
                                        <td class="text-end" style="padding: 1.5px 0;">Rp -</td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 1.5px 0;">Sisa kurang / lebih</td>
                                        <td style="padding: 1.5px 0;">:</td>
                                        <td class="text-end" style="padding: 1.5px 0;">Rp -</td>
                                    </tr>
                                </table>
                            </td>
                            <td></td>
                        </tr>
                        <tr>
                            <td></td>
                            <td></td>
                            <td class="align-top" style="padding: 6px 6px 0 6px;">
                                <div>Mengetahui/Menyetujui</div>
                                <div>Pejabat Pembuat Komitmen</div>
                                <div>BPS Kabupaten Kolaka Utara</div>
                                <div style="height: 48px;"></div>
                                <div class="fw-bold text-dark" id="rb_ppk_name">Hidayatullah, S.E.</div>
                                <div>NIP. <span id="rb_ppk_nip">198510292011011009</span></div>
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- Simulation of Document 4: Kuitansi -->
                <div id="det_kuitansi_paper" class="bg-white preview-a4-sheet rounded shadow-sm border mx-auto mb-4" style="font-size: 9.5pt;">
                    <div class="border border-dark p-3" style="border-color: #000 !important;">
                        <table class="table table-borderless table-sm mb-2" style="width: 100%; border-collapse: collapse;">
                            <tr>
                                <td rowspan="3" class="fw-bold align-top" style="width: 44%; font-size: 9.5pt; line-height: 1.3; padding: 0 8px 0 0;">
                                    <div>BADAN PUSAT STATISTIK</div>
                                    <div>KABUPATEN KOLAKA UTARA</div>
                                </td>
                                <td style="width: 16%; font-size: 8.5pt; line-height: 1.3; padding: 0 2px 1px 0; white-space: nowrap;">Kode MAK</td>
                                <td style="width: 2%; font-size: 8.5pt; line-height: 1.3; text-align: center; padding: 0 2px 1px 0;">:</td>
                                <td id="kui_mak_code" style="width: 38%; font-size: 8.5pt; line-height: 1.3; padding: 0 0 1px 2px; white-space: nowrap;"></td>
                            </tr>
                            <tr>
                                <td style="width: 16%; font-size: 8.5pt; line-height: 1.3; padding: 1px 2px 1px 0; white-space: nowrap;">Bukti Kas No.</td>
                                <td style="width: 2%; font-size: 8.5pt; line-height: 1.3; text-align: center; padding: 1px 2px 1px 0;">:</td>
                                <td id="kui_cash_voucher" style="width: 38%; font-size: 8.5pt; line-height: 1.3; padding: 1px 0 1px 2px; white-space: nowrap;"></td>
                            </tr>
                            <tr>
                                <td style="width: 16%; font-size: 8.5pt; line-height: 1.3; padding: 1px 2px 0 0; white-space: nowrap;">Tahun Anggaran</td>
                                <td style="width: 2%; font-size: 8.5pt; line-height: 1.3; text-align: center; padding: 1px 2px 0 0;">:</td>
                                <td id="kui_budget_year" style="width: 38%; font-size: 8.5pt; line-height: 1.3; padding: 1px 0 0 2px; white-space: nowrap;">2026</td>
                            </tr>
                        </table>

                        <div class="text-center fw-bold text-uppercase my-3" style="font-size: 11.5pt; letter-spacing: 1px;">KUITANSI</div>

                        <table class="table table-borderless table-sm mb-2" style="font-size: 9.5pt;">
                            <tr>
                                <td style="width: 205px; padding: 2.5px 0;">Sudah Terima Dari</td>
                                <td style="width: 14px; padding: 2.5px 0;">:</td>
                                <td id="kui_received_from" style="padding: 2.5px 0;">Kuasa Pengguna Anggaran Badan Pusat Statistik Kabupaten Kolaka Utara</td>
                            </tr>
                            <tr>
                                <td style="padding: 2.5px 0;">Uang Sebesar</td>
                                <td style="padding: 2.5px 0;">:</td>
                                <td class="fw-bold text-dark" id="kui_total_amt" style="padding: 2.5px 0;">Rp. 0</td>
                            </tr>
                            <tr>
                                <td style="padding: 2.5px 0;">Untuk Pembayaran</td>
                                <td style="padding: 2.5px 0;">:</td>
                                <td id="kui_payment_desc" style="padding: 2.5px 0; text-align: justify;">-</td>
                            </tr>
                            <tr>
                                <td style="padding: 2.5px 0;">Berdasarkan Surat Tugas Nomor</td>
                                <td style="padding: 2.5px 0;">:</td>
                                <td id="kui_st_number" style="padding: 2.5px 0;">-</td>
                            </tr>
                            <tr>
                                <td style="padding: 2.5px 0;">Tanggal</td>
                                <td style="padding: 2.5px 0;">:</td>
                                <td id="kui_st_date" style="padding: 2.5px 0;">-</td>
                            </tr>
                            <tr>
                                <td style="padding: 2.5px 0;">Untuk Perjalanan Dinas dari</td>
                                <td style="padding: 2.5px 0;">:</td>
                                <td id="kui_route_text" style="padding: 2.5px 0;">-</td>
                            </tr>
                            <tr>
                                <td style="padding: 6px 0 2px 0;">Terbilang</td>
                                <td style="padding: 6px 0 2px 0;">:</td>
                                <td class="fw-bold fst-italic text-dark" id="kui_total_terbilang" style="padding: 6px 0 2px 0;">Nol Rupiah</td>
                            </tr>
                        </table>

                        <div class="row" style="font-size: 9pt; margin-top: 4.5rem;">
                            <div class="col-4">
                                <div>Dibukukan pada tanggal &hellip;&hellip;&hellip;&hellip;</div>
                                <div>Bendahara Pengeluaran</div>
                                <div style="height: 68px;"></div>
                                <div class="fw-bold text-dark" id="kui_treasurer_name">Nasrullah, A.Md.Stat.</div>
                                <div>NIP. <span id="kui_treasurer_nip">199406092022031007</span></div>
                            </div>
                            <div class="col-4">
                                <div>an. Kuasa Pengguna Anggaran</div>
                                <div>Pejabat Pembuat Komitmen</div>
                                <div>BPS Kabupaten Kolaka Utara</div>
                                <div style="height: 52px;"></div>
                                <div class="fw-bold text-dark" id="kui_ppk_name">Hidayatullah, S.E.</div>
                                <div>NIP. <span id="kui_ppk_nip">198510292011011009</span></div>
                            </div>
                            <div class="col-4">
                                <div id="kui_signing_place_date">Lasusua, -</div>
                                <div>Yang Menerima,</div>
                                <div id="kui_sign_img_container" style="min-height: 68px; display: flex; align-items: center; justify-content: flex-start;"></div>
                                <div class="fw-bold text-dark" id="kui_sign_name">-</div>
                                <div id="kui_sign_nip">-</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Simulation of Surat Pernyataan Paper -->
                <div id="det_vehicle_stmt_paper" class="bg-white preview-a4-sheet rounded shadow-sm border mx-auto d-none">
                    @include('reports._kop_surat')

                    <div class="text-center my-3">
                        <h6 class="fw-bold mb-0" style="font-size: 11pt;">SURAT PERNYATAAN</h6>
                        <h6 class="fw-bold mb-0" style="font-size: 11pt;">TIDAK MENGGUNAKAN KENDARAAN DINAS</h6>
                    </div>

                    <div class="mb-2" style="font-size: 10.5pt;">Yang bertanda tangan di bawah ini:</div>
                    <table class="table table-borderless table-sm mb-3 ms-3" style="font-size: 10.5pt; width: auto;">
                        <tr>
                            <td style="width: 170px; padding: 2px 0;">Nama</td>
                            <td style="width: 15px; padding: 2px 0;">:</td>
                            <td class="fw-semibold text-dark" id="stmt_officer_name">-</td>
                        </tr>
                        <tr>
                            <td style="padding: 2px 0;">NIP/NIK</td>
                            <td style="padding: 2px 0;">:</td>
                            <td id="stmt_officer_nip">-</td>
                        </tr>
                        <tr>
                            <td style="padding: 2px 0;">Pangkat/Golongan</td>
                            <td style="padding: 2px 0;">:</td>
                            <td id="stmt_officer_rank">-</td>
                        </tr>
                        <tr>
                            <td style="padding: 2px 0;">Jabatan</td>
                            <td style="padding: 2px 0;">:</td>
                            <td id="stmt_officer_position">-</td>
                        </tr>
                        <tr>
                            <td style="padding: 2px 0;">Unit Kerja</td>
                            <td style="padding: 2px 0;">:</td>
                            <td>BPS Kabupaten Kolaka Utara</td>
                        </tr>
                    </table>

                    <p style="text-align: justify; font-size: 10.5pt; line-height: 1.5; margin-bottom: 12px;" id="stmt_body_text">
                        Menerangkan bahwa dalam rangka pelaksanaan tugas perjalanan dinas biasa dalam kota, saya benar-benar tidak menggunakan kendaraan dinas.
                    </p>

                    <p style="text-align: justify; font-size: 10.5pt; line-height: 1.5; margin-bottom: 25px;">
                        Demikian pernyataan ini kami buat dengan sebenar-benarnya untuk dipergunakan sebagaimana mestinya. Apabila terdapat kekeliruan dalam pertanggungjawaban SPD dan mengakibatkan kerugian negara, kami bersedia dituntut sesuai peraturan yang berlaku dan mengembalikan biaya transpor yang sudah terlanjur saya terima ke kas negara.
                    </p>

                    <div class="row mt-4 pt-2">
                        <div class="col-6"></div>
                        <div class="col-6 text-center" style="font-size: 10.5pt;">
                            <div id="stmt_signing_place_date">Lasusua, -</div>
                            <div>Pelaksana Perjalanan Dinas,</div>
                            <div id="stmt_sign_img_container" style="min-height: 65px; display: flex; align-items: center; justify-content: center; margin: 4px 0;">
                                <!-- Signature img or space -->
                            </div>
                            <div class="fw-bold text-dark" id="stmt_sign_name">-</div>
                            <div style="font-size: 9.5pt;" id="stmt_sign_nip"></div>
                        </div>
                    </div>
                </div>

