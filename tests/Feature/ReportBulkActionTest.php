<?php

namespace Tests\Feature;

use App\Models\OfficerReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportBulkActionTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected OfficerReport $report1;
    protected OfficerReport $report2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'username' => 'test_admin_rep',
            'is_master_admin' => false,
            'status' => 'active',
        ]);

        $officer = User::factory()->create([
            'role' => 'petugas',
            'username' => 'test_officer_rep',
            'status' => 'active',
        ]);

        $this->report1 = OfficerReport::create([
            'user_id' => $officer->id,
            'officer_name' => $officer->name,
            'activity_title' => 'Laporan Lapangan 1',
            'activity_date' => now(),
            'work_description' => 'Hasil wawancara 1',
            'status' => 'submitted',
        ]);

        $this->report2 = OfficerReport::create([
            'user_id' => $officer->id,
            'officer_name' => $officer->name,
            'activity_title' => 'Laporan Lapangan 2',
            'activity_date' => now(),
            'work_description' => 'Hasil wawancara 2',
            'status' => 'submitted',
        ]);
    }

    public function test_bulk_action_can_approve_reports(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.reports.bulk-action'), [
            'action' => 'approve',
            'report_ids' => [$this->report1->id, $this->report2->id],
        ]);

        $response->assertRedirect();
        $this->assertEquals('approved', $this->report1->fresh()->status);
        $this->assertEquals('approved', $this->report2->fresh()->status);
    }

    public function test_bulk_action_can_delete_reports(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.reports.bulk-action'), [
            'action' => 'delete',
            'report_ids' => [$this->report1->id, $this->report2->id],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseMissing('officer_reports', ['id' => $this->report1->id]);
        $this->assertDatabaseMissing('officer_reports', ['id' => $this->report2->id]);
    }

    public function test_single_delete_report_removes_record_permanently_and_prevents_number_collision(): void
    {
        $officer = User::where('username', 'test_officer_rep')->firstOrFail();
        $year = now()->format('Y');
        $targetNumber = "LAP/{$year}/0099";

        $report = OfficerReport::create([
            'report_number' => $targetNumber,
            'user_id' => $officer->id,
            'activity_title' => 'Laporan Untuk Dihapus Permanen',
            'activity_date' => now()->toDateString(),
            'work_description' => 'Tes hapus permanen.',
            'status' => 'submitted',
        ]);

        $res = $this->actingAs($this->admin)->delete(route('admin.reports.destroy', $report));
        $res->assertRedirect();
        $res->assertSessionHas('success');

        $this->assertDatabaseMissing('officer_reports', ['id' => $report->id]);
        $this->assertDatabaseMissing('officer_reports', ['report_number' => $targetNumber]);
    }

    public function test_petugas_can_submit_expense_items_and_admin_can_edit_and_approve(): void
    {
        $officer = User::where('username', 'test_officer_rep')->firstOrFail();

        $resp = $this->actingAs($officer)->post(route('petugas.reports.store'), [
            'activity_title' => 'Survei Lapangan Pengeluaran Riil',
            'activity_date' => now()->toDateString(),
            'signing_date' => now()->toDateString(),
            'work_description' => 'Wawancara responden selesai.',
            'action_type' => 'submitted',
            'expense_descriptions' => ['Biaya transport dari Kec. Lambai ke Kantor BPS (P.P.)'],
            'expense_amounts' => [75000],
            'include_vehicle_statement' => '1',
        ]);

        $resp->assertRedirect();
        $report = OfficerReport::where('activity_title', 'Survei Lapangan Pengeluaran Riil')->firstOrFail();
        $this->assertEquals(75000, $report->total_expense);

        // Admin views & edits expense_items then approves
        $adminUpdate = $this->actingAs($this->admin)->put(route('admin.reports.update', $report), [
            'officer_name' => $officer->name,
            'activity_title' => 'Survei Lapangan Pengeluaran Riil',
            'activity_date' => now()->toDateString(),
            'work_description' => 'Wawancara responden selesai.',
            'expense_descriptions' => ['Biaya transport disesuaikan Admin'],
            'expense_amounts' => [100000],
            'after_action' => 'approve',
        ]);

        $adminUpdate->assertRedirect();
        $report->refresh();
        $this->assertEquals(100000, $report->total_expense);
        $this->assertEquals('approved', $report->status);
    }

    public function test_expense_above_170000_requires_receipt_before_submit_and_approve(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $officer = User::where('username', 'test_officer_rep')->firstOrFail();

        // Petugas cannot submit without receipt when expense > 170000
        $failResp = $this->actingAs($officer)->post(route('petugas.reports.store'), [
            'activity_title' => 'Perjadin Biaya Besar',
            'activity_date' => now()->toDateString(),
            'signing_date' => now()->toDateString(),
            'work_description' => 'Tugas luar kota.',
            'action_type' => 'submitted',
            'expense_descriptions' => ['Biaya transport jarak jauh'],
            'expense_amounts' => [175000],
        ]);
        $failResp->assertSessionHas('error');
        $this->assertDatabaseMissing('officer_reports', ['activity_title' => 'Perjadin Biaya Besar']);

        // Petugas can submit with receipt uploaded
        $receiptFile = \Illuminate\Http\UploadedFile::fake()->image('nota.jpg');
        $okResp = $this->actingAs($officer)->post(route('petugas.reports.store'), [
            'activity_title' => 'Perjadin Biaya Besar',
            'activity_date' => now()->toDateString(),
            'signing_date' => now()->toDateString(),
            'work_description' => 'Tugas luar kota.',
            'action_type' => 'submitted',
            'expense_descriptions' => ['Biaya transport jarak jauh'],
            'expense_amounts' => [175000],
            'expense_receipt' => $receiptFile,
        ]);
        $okResp->assertRedirect();
        $report = OfficerReport::where('activity_title', 'Perjadin Biaya Besar')->firstOrFail();
        $this->assertNotNull($report->expense_receipt_path);

        // If Admin removes/has no receipt on an >170k report, Admin cannot approve
        $reportNoReceipt = OfficerReport::create([
            'user_id' => $officer->id,
            'officer_name' => $officer->name,
            'activity_title' => 'Laporan Tanpa Nota > 170rb',
            'activity_date' => now(),
            'work_description' => 'Test',
            'expense_items' => [['description' => 'Transport mahal', 'amount' => 200000]],
            'status' => 'submitted',
        ]);

        $approveFail = $this->actingAs($this->admin)->patch(route('admin.reports.approve', $reportNoReceipt));
        $approveFail->assertSessionHas('error');
        $this->assertEquals('submitted', $reportNoReceipt->fresh()->status);

        // Admin approves the one WITH receipt
        $approveOk = $this->actingAs($this->admin)->patch(route('admin.reports.approve', $report));
        $approveOk->assertSessionHas('success');
        $this->assertEquals('approved', $report->fresh()->status);

        // Admin index shows receipt preview without file upload input; Petugas index has file upload input
        $adminView = $this->actingAs($this->admin)->get(route('admin.reports.index'));
        $adminView->assertOk();
        $adminView->assertSee('adm_edit_receipt_existing_img');
        $adminView->assertDontSee('name="expense_receipt"', false);

        $petugasView = $this->actingAs($officer)->get(route('petugas.reports.index'));
        $petugasView->assertOk();
        $petugasView->assertSee('name="expense_receipt"', false);
    }

    public function test_admin_can_export_reports_to_excel_and_upload_updates_only_existing_reports(): void
    {
        $officer = User::factory()->create([
            'name' => 'Petugas Export Report',
            'username' => 'petugas_exp_rep',
            'nik' => '7408011223344556',
            'rank' => 'Penata Muda / IIIa',
            'position' => 'Statistisi Ahli Pertama',
            'role' => 'petugas',
            'status' => 'active',
        ]);

        $report = OfficerReport::create([
            'report_number' => 'LAP/2026/7701',
            'user_id' => $officer->id,
            'officer_name' => $officer->name,
            'officer_nip' => $officer->nik,
            'officer_rank' => 'Penata Muda / IIIa',
            'officer_position' => 'Statistisi Ahli Pertama',
            'activity_title' => 'Pendataan Uji Excel Laporan',
            'activity_date' => '2026-12-04',
            'origin_location' => 'Kantor BPS Kolaka Utara',
            'activity_location' => 'Kecamatan Lasusua',
            'destination_location' => 'Kecamatan Lasusua',
            'work_description' => 'Uraian awal sebelum upload Excel.',
            'expense_items' => [['description' => 'Translok Lasusua', 'amount' => 170000]],
            'status' => 'submitted',
        ]);

        $indexRes = $this->actingAs($this->admin)->get(route('admin.reports.index'));
        $indexRes->assertOk();
        $indexRes->assertSee('Download Excel');
        $indexRes->assertSee('Upload Excel');

        // 1. Export Excel (.xlsx) filtered by search
        $exportRes = $this->actingAs($this->admin)->get(route('admin.reports.export-excel', [
            'search' => 'LAP/2026/7701',
        ]));
        $exportRes->assertOk();
        $exportRes->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $tmpXlsx = tempnam(sys_get_temp_dir(), 'test_rep_exp_') . '.xlsx';
        file_put_contents($tmpXlsx, $exportRes->streamedContent());
        try {
            $rawRows = app(\App\Services\SimpleExcelParser::class)->getRawXlsxRows($tmpXlsx);
            $this->assertCount(2, $rawRows);
            $this->assertSame('Nomor Laporan', $rawRows[0]['B'] ?? null);
            $this->assertSame('Pangkat/Golongan', $rawRows[0]['E'] ?? null);
            $this->assertSame('Jabatan', $rawRows[0]['F'] ?? null);
            $this->assertSame('LAP/2026/7701', $rawRows[1]['B'] ?? null);
            $this->assertSame('Penata Muda / IIIa', $rawRows[1]['E'] ?? null);
            $this->assertSame('Statistisi Ahli Pertama', $rawRows[1]['F'] ?? null);
        } finally {
            @unlink($tmpXlsx);
        }

        // 2. Preview & Upload edited CSV updating the existing report by Nomor Laporan
        $csvUpdate = "\xEF\xBB\xBF" .
            "Nomor Laporan,Nama Pelaksana,Pangkat/Golongan,Jabatan,Nomor Surat Tugas,Tanggal Surat Tugas (YYYY-MM-DD),Lokasi Tujuan,Uraian Hasil Kegiatan,Status Laporan,Catatan Admin\n" .
            "\"LAP/2026/7701\",\"Petugas Export Report\",\"Penata / IIIc\",\"Statistisi Ahli Muda\",\"B-999/74080/ST/2026\",\"2026-12-03\",\"Kecamatan Wawo\",\"Uraian sudah diperbarui via Excel.\",\"Disetujui\",\"Sudah lengkap & valid.\"\n";

        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('update_reports.csv', $csvUpdate);

        $previewRes = $this->actingAs($this->admin)->postJson(route('admin.reports.preview-excel'), [
            'excel_file' => $file,
        ]);
        $previewRes->assertOk();
        $previewRes->assertJsonPath('matched_count', 1);
        $previewRes->assertJsonPath('unmatched_count', 0);

        $importRes = $this->actingAs($this->admin)->post(route('admin.reports.import-excel'), [
            'excel_file' => $file,
        ]);
        $importRes->assertRedirect();
        $importRes->assertSessionHas('success');

        $report->refresh();
        $this->assertSame('Penata / IIIc', $report->officer_rank);
        $this->assertSame('Statistisi Ahli Muda', $report->officer_position);
        $this->assertSame('B-999/74080/ST/2026', $report->st_number);
        $this->assertSame('2026-12-03', $report->st_date?->format('Y-m-d'));
        $this->assertSame('Kecamatan Wawo', $report->activity_location);
        $this->assertSame('Uraian sudah diperbarui via Excel.', $report->work_description);
        $this->assertSame('approved', $report->status);
        $this->assertSame('Sudah lengkap & valid.', $report->admin_notes);
        // Existing itemized expense_items are preserved
        $this->assertSame(170000, $report->total_expense);

        // 3. Unknown Nomor Laporan is rejected without creating new rows
        $csvUnknown = "\xEF\xBB\xBF" .
            "Nomor Laporan,Uraian Hasil Kegiatan\n" .
            "\"LAP/2026/999999\",\"Tidak boleh dibuat baru\"\n";
        $unknownFile = \Illuminate\Http\UploadedFile::fake()->createWithContent('unknown_report.csv', $csvUnknown);

        $beforeCount = OfficerReport::count();
        $failImport = $this->actingAs($this->admin)->post(route('admin.reports.import-excel'), [
            'excel_file' => $unknownFile,
        ]);
        $failImport->assertRedirect();
        $failImport->assertSessionHas('error');
        $this->assertSame($beforeCount, OfficerReport::count());
    }

    public function test_admin_can_return_report_from_edit_modal_and_petugas_sees_clickable_perlu_diperbaiki_status(): void
    {
        $officer = User::factory()->create([
            'name' => 'Petugas Uji Kembalikan',
            'username' => 'petugas_uji_kembalikan',
            'role' => 'petugas',
            'status' => 'active',
        ]);

        $report = OfficerReport::create([
            'report_number' => 'LAP/2026/6601',
            'user_id' => $officer->id,
            'officer_name' => $officer->name,
            'activity_title' => 'Laporan Uji Dikembalikan Admin',
            'activity_date' => '2026-12-04',
            'work_description' => 'Uraian awal sebelum dikembalikan admin.',
            'status' => 'submitted',
        ]);

        // Admin index edit modal shows Kembalikan ke Petugas button
        $adminIndex = $this->actingAs($this->admin)->get(route('admin.reports.index'));
        $adminIndex->assertOk();
        $adminIndex->assertSee('Kembalikan ke Petugas');

        // Admin clicks Kembalikan ke Petugas from Edit Inputan Laporan modal
        $returnRes = $this->actingAs($this->admin)->put(route('admin.reports.update', $report), [
            'officer_name' => $officer->name,
            'activity_title' => 'Laporan Uji Dikembalikan Admin',
            'activity_date' => '2026-12-04',
            'work_description' => 'Uraian awal sebelum dikembalikan admin.',
            'admin_notes' => 'Mohon lengkapi dokumentasi foto di lokasi desa.',
            'after_action' => 'revision_needed',
        ]);
        $returnRes->assertRedirect();
        $returnRes->assertSessionHas('success');

        $report->refresh();
        $this->assertSame('revision_needed', $report->status);
        $this->assertSame('Mohon lengkapi dokumentasi foto di lokasi desa.', $report->admin_notes);

        // Officer notice is created
        $this->assertDatabaseHas('officer_notices', [
            'user_id' => $officer->id,
            'type' => 'report_revision',
        ]);

        // Petugas sees clickable Perlu Diperbaiki badge and revisionNotesModal
        $petugasRes = $this->actingAs($officer)->get(route('petugas.reports.index'));
        $petugasRes->assertOk();
        $petugasRes->assertSee('Perlu Diperbaiki');
        $petugasRes->assertSee('openRevisionNotesModal(');
        $petugasRes->assertSee('id="revisionNotesModal"', false);
        $petugasRes->assertSee('Mohon lengkapi dokumentasi foto di lokasi desa.');
    }

    public function test_petugas_report_store_skips_soft_deleted_and_existing_report_numbers(): void
    {
        $officer = User::factory()->create([
            'name' => 'Petugas Nomor Unik',
            'username' => 'petugas_nomor_unik',
            'role' => 'petugas',
            'status' => 'active',
        ]);

        $year = now()->format('Y');
        $softDeleted = OfficerReport::create([
            'report_number' => "LAP/{$year}/0001",
            'user_id' => $officer->id,
            'activity_title' => 'Laporan Lama Terhapus',
            'activity_date' => now()->toDateString(),
            'work_description' => 'Data lama.',
            'status' => 'draft',
        ]);
        $softDeleted->delete();

        $gapReport = OfficerReport::create([
            'report_number' => "LAP/{$year}/0003",
            'user_id' => $officer->id,
            'activity_title' => 'Laporan Nomor Loncat',
            'activity_date' => now()->toDateString(),
            'work_description' => 'Data nomor 3.',
            'status' => 'submitted',
        ]);
        $gapReport->delete();

        $res = $this->actingAs($officer)->post(route('petugas.reports.store'), [
            'activity_title' => 'Laporan Baru Anti Duplikat',
            'activity_date' => now()->toDateString(),
            'signing_date' => now()->toDateString(),
            'signing_city' => 'Lasusua',
            'work_description' => 'Memastikan nomor laporan tidak bentrok dengan soft-delete.',
            'action_type' => 'submitted',
            'skip_photo_for_testing' => 1,
        ]);

        $res->assertRedirect();
        $res->assertSessionHas('success');

        $created = OfficerReport::where('activity_title', 'Laporan Baru Anti Duplikat')->firstOrFail();
        $this->assertSame("LAP/{$year}/0004", $created->report_number);
    }

    public function test_pegawai_reports_page_renders_accountability_declaration_switch(): void
    {
        $pegawai = User::factory()->create([
            'name' => 'Pegawai Uji Pernyataan',
            'username' => 'pegawai_uji_pernyataan',
            'role' => 'pegawai',
            'status' => 'active',
        ]);

        $res = $this->actingAs($pegawai)->get(route('petugas.reports.index'));
        $res->assertOk();
        $res->assertSee('Menyatakan bahwa dokumen pertanggungjawaban dan rincian biaya yang diajukan adalah benar serta sah.');
        $res->assertSee('id="create_accountability_confirmed"', false);
        $res->assertSee('id="edit_accountability_confirmed"', false);
        $res->assertSee('form-check form-switch');
    }

    public function test_receipt_threshold_checks_translok_only_not_total_including_uang_harian(): void
    {
        $officer = User::where('username', 'test_officer_rep')->firstOrFail();

        // 1. Translok 170.000 + Uang Harian 150.000 = Total 320.000 -> NOT > 170.000 translok -> no receipt required
        $reportOpDefault = OfficerReport::create([
            'user_id' => $officer->id,
            'officer_name' => $officer->name,
            'activity_title' => 'Perjadin OP Translok 170rb',
            'activity_date' => now(),
            'work_description' => 'Tugas OP lebih dari 8 jam.',
            'expense_items' => [
                ['description' => 'Biaya translok dari Lasusua ke wotu (P.P.) selama 1 hari', 'amount' => 170000],
                ['description' => 'Uang harian perjalanan dinas dalam kota lebih dari 8 jam (1 hari)', 'amount' => 150000],
            ],
            'status' => 'submitted',
        ]);

        $this->assertSame(170000, $reportOpDefault->transport_expense);
        $this->assertSame(320000, $reportOpDefault->total_expense);
        $this->assertFalse($reportOpDefault->requiresExpenseReceipt());
        $this->assertFalse($reportOpDefault->hasMissingRequiredReceipt());

        $this->actingAs($this->admin)
            ->patch(route('admin.reports.approve', $reportOpDefault))
            ->assertSessionHas('success');
        $this->assertSame('approved', $reportOpDefault->fresh()->status);

        // 2. Translok 175.000 + Uang Harian 150.000 = Total 325.000 -> Translok > 170.000 -> receipt IS required
        $reportHighTranslok = OfficerReport::create([
            'user_id' => $officer->id,
            'officer_name' => $officer->name,
            'activity_title' => 'Perjadin Translok 175rb',
            'activity_date' => now(),
            'work_description' => 'Tugas OP translok tinggi.',
            'expense_items' => [
                ['description' => 'Biaya translok dari Lasusua ke Tolala (P.P.) selama 1 hari', 'amount' => 175000],
                ['description' => 'Uang harian perjalanan dinas dalam kota lebih dari 8 jam (1 hari)', 'amount' => 150000],
            ],
            'status' => 'submitted',
        ]);

        $this->assertSame(175000, $reportHighTranslok->transport_expense);
        $this->assertTrue($reportHighTranslok->requiresExpenseReceipt());
        $this->assertTrue($reportHighTranslok->hasMissingRequiredReceipt());

        $this->actingAs($this->admin)
            ->patch(route('admin.reports.approve', $reportHighTranslok))
            ->assertSessionHas('error');
        $this->assertSame('submitted', $reportHighTranslok->fresh()->status);
    }

    public function test_daftar_pengeluaran_riil_excludes_uang_harian_and_shows_only_translok(): void
    {
        $officer = User::factory()->create([
            'username' => 'mitra_dpr_test',
            'role' => 'petugas',
            'position' => 'Mitra',
            'status' => 'active',
        ]);

        $report = OfficerReport::create([
            'report_number' => 'LAP/2026/8899',
            'user_id' => $officer->id,
            'officer_name' => $officer->name,
            'officer_nip' => '7408015011000001',
            'officer_position' => 'Mitra',
            'activity_title' => 'Pendataan Lapangan',
            'activity_date' => '2026-12-07',
            'work_description' => 'Melaksanakan koordinasi lapangan.',
            'expense_items' => [
                ['description' => 'Biaya translok dari Lasusua (Totallang) ke wotu (P.P.) selama 1 hari', 'amount' => 170000],
                ['description' => 'Uang harian perjalanan dinas dalam kota lebih dari 8 jam (1 hari)', 'amount' => 150000],
            ],
            'status' => 'submitted',
        ]);

        $this->assertCount(2, $report->resolved_expense_items);
        $this->assertSame(320000, $report->total_expense);

        $this->assertCount(1, $report->dpr_expense_items);
        $this->assertSame(
            'Biaya translok dari Lasusua (Totallang) ke wotu (P.P.) selama 1 hari',
            $report->dpr_expense_items[0]['description']
        );
        $this->assertSame(170000, $report->dpr_expense_items[0]['amount']);
        $this->assertSame(170000, $report->dpr_total_expense);
        $this->assertSame('Seratus Tujuh Puluh Ribu Rupiah', $report->dpr_total_expense_terbilang);

        $pdfHtml = view('pdf.officer_report', ['report' => $report->fresh('user')])->render();
        $dprStart = strpos($pdfHtml, 'DOKUMEN 2: DAFTAR PENGELUARAN RIIL');
        $rbStart = strpos($pdfHtml, 'DOKUMEN 3: RINCIAN BIAYA PERJALANAN DINAS');
        $stmtStart = strpos($pdfHtml, 'OPSIONAL: SURAT PERNYATAAN TIDAK MENGGUNAKAN KENDARAAN DINAS');
        $this->assertNotFalse($dprStart);
        $this->assertNotFalse($rbStart);
        $this->assertNotFalse($stmtStart);
        $this->assertTrue($dprStart < $rbStart && $rbStart < $stmtStart);

        $dprSection = substr($pdfHtml, $dprStart, $rbStart - $dprStart);
        $this->assertStringContainsString('Biaya translok dari Lasusua (Totallang) ke wotu (P.P.) selama 1 hari', $dprSection);
        $this->assertStringContainsString('Rp. 170.000,-', $dprSection);
        $this->assertStringContainsString('(Seratus Tujuh Puluh Ribu Rupiah)', $dprSection);
        $this->assertStringNotContainsString('Uang harian perjalanan dinas dalam kota lebih dari 8 jam (1 hari)', $dprSection);
        $this->assertStringNotContainsString('Rp. 150.000,-', $dprSection);
        $this->assertStringNotContainsString('Rp. 320.000,-', $dprSection);
    }

    public function test_rincian_biaya_perjalanan_dinas_renders_for_mitra_op_and_organik_ok(): void
    {
        $mitra = User::factory()->create([
            'username' => 'mitra_rb_test',
            'role' => 'petugas',
            'position' => 'Mitra',
            'rank' => '-',
            'status' => 'active',
        ]);

        $organik = User::factory()->create([
            'username' => 'organik_rb_test',
            'name' => 'Dini Amirul, S.ST, MIDS, M.Ec.Dev.',
            'nik' => '198712242009122001',
            'role' => 'pegawai',
            'rank' => 'Pembina, IV/a',
            'position' => 'Kepala BPS Kabupaten Kolaka Utara',
            'status' => 'active',
        ]);

        $mitraReport = OfficerReport::create([
            'report_number' => 'LAP/2026/8901',
            'user_id' => $mitra->id,
            'officer_name' => $mitra->name,
            'officer_nip' => '7408015011000001',
            'officer_rank' => '-',
            'officer_position' => 'Mitra',
            'st_number' => 'B-1854/74080/KP.650/2026',
            'st_date' => '2026-11-18',
            'activity_title' => 'Pendataan OP Mitra',
            'activity_location' => 'Kecamatan Batu Putih',
            'activity_date' => '2026-11-23',
            'signing_city' => 'Lasusua',
            'signing_date' => '2026-11-23',
            'work_description' => 'Melaksanakan tugas OP.',
            'expense_items' => [
                ['description' => 'Biaya translok dari Lasusua ke Batu Putih (P.P.) selama 1 hari', 'amount' => 170000],
                ['description' => 'Uang harian perjalanan dinas dalam kota lebih dari 8 jam (1 hari)', 'amount' => 150000],
            ],
            'include_vehicle_statement' => true,
            'status' => 'submitted',
        ]);

        $mitraRb = $mitraReport->fresh('user')->rincian_biaya;
        $this->assertSame('-', $mitraRb['rank_and_position']);
        $this->assertTrue($mitraRb['is_op']);
        $this->assertSame(170000, $mitraRb['transport_amount']);
        $this->assertSame(150000, $mitraRb['daily_allowance_amount']);
        $this->assertSame(320000, $mitraRb['total_amount']);

        $mitraHtml = view('pdf.officer_report', ['report' => $mitraReport->fresh('user')])->render();
        $rbPos = strpos($mitraHtml, 'DOKUMEN 3: RINCIAN BIAYA PERJALANAN DINAS');
        $kuiPos = strpos($mitraHtml, 'DOKUMEN 4: KUITANSI');
        $stmtPos = strpos($mitraHtml, 'OPSIONAL: SURAT PERNYATAAN');
        $this->assertNotFalse($rbPos);
        $this->assertNotFalse($kuiPos);
        $this->assertNotFalse($stmtPos);
        $this->assertTrue($rbPos < $kuiPos && $kuiPos < $stmtPos);

        $rbSection = substr($mitraHtml, $rbPos, $kuiPos - $rbPos);
        $this->assertStringContainsString('RINCIAN BIAYA PERJALANAN DINAS', $rbSection);
        $this->assertStringContainsString('B-1854/74080/KP.650/2026', $rbSection);
        $this->assertStringContainsString('18 November 2026', $rbSection);
        $this->assertStringContainsString('Kecamatan Batu Putih', $rbSection);
        $this->assertStringContainsString('1 hari (23 November 2026)', $rbSection);
        $this->assertStringContainsString('170.000', $rbSection);
        $this->assertStringContainsString('Uang Harian selama 1 hari @Rp150.000', $rbSection);
        $this->assertStringContainsString('150.000', $rbSection);
        $this->assertStringContainsString('320.000', $rbSection);
        $this->assertStringContainsString('Tiga Ratus Dua Puluh Ribu Rupiah', $rbSection);
        $this->assertStringContainsString('PERHITUNGAN SPD RAMPUNG', $rbSection);
        $this->assertStringContainsString('Nasrullah, A.Md.Stat.', $rbSection);
        $this->assertStringNotContainsString('<hr', $rbSection);

        $kuitansiSection = substr($mitraHtml, $kuiPos, $stmtPos - $kuiPos);
        $this->assertStringContainsString('KUITANSI', $kuitansiSection);
        $this->assertStringContainsString('Kuasa Pengguna Anggaran Badan Pusat Statistik Kabupaten Kolaka Utara', $kuitansiSection);
        $this->assertStringContainsString('Rp. 320.000', $kuitansiSection);
        $this->assertStringContainsString('Tiga Ratus Dua Puluh Ribu Rupiah', $kuitansiSection);
        $this->assertStringContainsString('B-1854/74080/KP.650/2026', $kuitansiSection);
        $this->assertStringContainsString('18 November 2026', $kuitansiSection);
        $this->assertStringContainsString('Kecamatan Batu Putih, pada tanggal 23 November 2026', $kuitansiSection);
        $this->assertStringContainsString('Nasrullah, A.Md.Stat.', $kuitansiSection);
        $this->assertStringContainsString('an. Kuasa Pengguna Anggaran', $kuitansiSection);
        $this->assertStringContainsString('7408015011000001', $kuitansiSection);

        $organikReport = OfficerReport::create([
            'report_number' => 'LAP/2026/8902',
            'user_id' => $organik->id,
            'officer_name' => $organik->name,
            'officer_nip' => $organik->nik,
            'id_type' => 'NIP',
            'officer_rank' => $organik->rank,
            'officer_position' => $organik->position,
            'st_number' => 'B-1855/74080/KP.650/2026',
            'st_date' => '2026-11-18',
            'activity_title' => 'Pengawasan OK Organik',
            'activity_location' => 'Kecamatan Pakue',
            'activity_date' => '2026-11-23',
            'work_description' => 'Pengawasan lapangan.',
            'expense_items' => [
                ['description' => 'Biaya translok dari Lasusua ke Pakue (P.P.) selama 1 hari', 'amount' => 170000],
            ],
            'status' => 'submitted',
        ]);

        $organikRb = $organikReport->fresh('user')->rincian_biaya;
        $this->assertSame('Pembina, IV/a / Kepala BPS Kabupaten Kolaka Utara', $organikRb['rank_and_position']);
        $this->assertFalse($organikRb['is_op']);
        $this->assertSame(170000, $organikRb['transport_amount']);
        $this->assertSame(0, $organikRb['daily_allowance_amount']);
        $this->assertSame(170000, $organikRb['total_amount']);

        $organikHtml = view('pdf.officer_report', ['report' => $organikReport->fresh('user')])->render();
        $this->assertStringContainsString('Pembina, IV/a / Kepala BPS Kabupaten Kolaka Utara', $organikHtml);
        $this->assertStringNotContainsString('@Rp150.000', $organikHtml);
    }

    public function test_schedule_kode_mak_saves_on_create_update_and_pulls_into_kuitansi(): void
    {
        $indexRes = $this->actingAs($this->admin)->get(route('admin.schedules.index'));
        $indexRes->assertOk();
        $indexRes->assertSee('3. Kode MAK');

        $storeRes = $this->actingAs($this->admin)->post(route('admin.schedules.store'), [
            'title' => 'Agenda Uji Kode MAK',
            'start_time' => '2026-12-10 08:00:00',
            'end_time' => '2026-12-10 17:00:00',
            'origin_location' => 'Kantor BPS Kolaka Utara',
            'status' => 'scheduled',
            'sk_number' => 'B-1888/74080/KP.650/2026',
            'sk_date' => '2026-12-01',
            'sk_subject' => 'Uji MAK Agenda',
            'sk_document_link' => 'https://drive.google.com/file/d/test-mak',
            'kode_MAK' => '054.01.GG.2902.BMA.006.532.524113',
        ]);
        $storeRes->assertRedirect();

        $schedule = \App\Models\Schedule::where('title', 'Agenda Uji Kode MAK')->firstOrFail();
        $this->assertSame('054.01.GG.2902.BMA.006.532.524113', $schedule->kode_MAK);

        $showRes = $this->actingAs($this->admin)->get(route('admin.schedules.show', $schedule));
        $showRes->assertOk();
        $showRes->assertSee('054.01.GG.2902.BMA.006.532.524113');

        $this->actingAs($this->admin)->put(route('admin.schedules.update', $schedule), [
            'title' => 'Agenda Uji Kode MAK',
            'start_time' => '2026-12-10 08:00:00',
            'end_time' => '2026-12-10 17:00:00',
            'origin_location' => 'Kantor BPS Kolaka Utara',
            'status' => 'scheduled',
            'kode_MAK' => '054.01.GG.2902.BMA.006.532.524119',
        ])->assertRedirect();

        $schedule->refresh();
        $this->assertSame('054.01.GG.2902.BMA.006.532.524119', $schedule->kode_MAK);

        $officer = User::factory()->create([
            'username' => 'mitra_mak_test',
            'role' => 'petugas',
            'position' => 'Mitra',
            'status' => 'active',
        ]);

        $report = OfficerReport::create([
            'report_number' => 'LAP/2026/8909',
            'user_id' => $officer->id,
            'schedule_id' => $schedule->id,
            'officer_name' => $officer->name,
            'officer_nip' => '7408015011000009',
            'officer_position' => 'Mitra',
            'activity_title' => 'Pendataan MAK',
            'activity_date' => '2026-12-10',
            'work_description' => 'Pelaksanaan pendataan.',
            'expense_items' => [
                ['description' => 'Biaya translok dari Lasusua ke Pakue (P.P.) selama 1 hari', 'amount' => 170000],
            ],
            'status' => 'submitted',
        ]);

        $this->assertSame('054.01.GG.2902.BMA.006.532.524119', $report->fresh(['schedule', 'user'])->kuitansi['mak_code']);
        $freshReport = $report->fresh(['schedule', 'user']);
        $pdfHtml = view('pdf.officer_report', ['report' => $freshReport])->render();
        $this->assertStringContainsString('054.01.GG.2902.BMA.006.532.524119', $pdfHtml);

        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($pdfHtml);
        $dompdf->setPaper('a4', 'portrait');

        $boxRight = null;
        $makTextEnd = null;
        $makTdStart = null;
        $tahunLabelRight = null;
        $metrics = $dompdf->getFontMetrics();
        $dompdf->setCallbacks([
            'kuitansi_check' => [
                'event' => 'end_frame',
                'f' => function ($frame) use (&$boxRight, &$makTextEnd, &$makTdStart, &$tahunLabelRight, $metrics) {
                    $node = $frame->get_node();
                    if ($node instanceof \DOMElement && $node->tagName === 'div' && str_contains($node->getAttribute('class'), 'kuitansi-box')) {
                        $bb = $frame->get_border_box();
                        $boxRight = $bb['x'] + $bb['w'];
                    }
                    if ($node instanceof \DOMElement && $node->tagName === 'td') {
                        $txt = trim($node->textContent ?? '');
                        $style = $frame->get_style();
                        $bb = $frame->get_border_box();
                        if ($txt === 'Tahun Anggaran') {
                            $tahunLabelRight = $bb['x'] + $metrics->getTextWidth('Tahun Anggaran', $style->font_family, $style->font_size);
                        }
                        if ($txt === '054.01.GG.2902.BMA.006.532.524119') {
                            $makTdStart = $bb['x'];
                            $makTextEnd = $makTdStart + $metrics->getTextWidth($txt, $style->font_family, $style->font_size);
                        }
                    }
                },
            ],
        ]);
        $dompdf->render();

        $this->assertNotNull($boxRight);
        $this->assertNotNull($makTextEnd);
        $this->assertLessThan($boxRight - 10, $makTextEnd, "Kode MAK text right edge ({$makTextEnd}) must stay inside Kuitansi box ({$boxRight})");
        $this->assertNotNull($tahunLabelRight);
        $this->assertNotNull($makTdStart);
        $this->assertLessThan(20, $makTdStart - $tahunLabelRight, "Value start ({$makTdStart}) must sit close to Tahun Anggaran ({$tahunLabelRight})");
    }

    public function test_admin_can_generate_nominatif_excel_and_marks_selected_reports_with_nominatif_badge(): void
    {
        $officerA = User::factory()->create([
            'username' => 'nom_officer_a',
            'name' => 'Dini Amirul, S.ST',
            'role' => 'pegawai',
            'status' => 'active',
        ]);
        $officerB = User::factory()->create([
            'username' => 'nom_officer_b',
            'name' => 'Kasmada, S.P.',
            'role' => 'pegawai',
            'status' => 'active',
        ]);

        $schedule = \App\Models\Schedule::create([
            'title' => 'Pengawasan PES SE 2026',
            'start_time' => '2026-11-23 08:00:00',
            'end_time' => '2026-11-23 17:00:00',
            'location' => 'Kolaka Utara',
            'origin_location' => 'Kantor BPS Kolaka Utara',
            'destination_location' => 'Kecamatan Batu Putih',
            'status' => 'scheduled',
            'kode_MAK' => '054.01.GG.2902.BMA.006.532.524113',
        ]);

        $repA = OfficerReport::create([
            'report_number' => 'LAP/2026/9101',
            'user_id' => $officerA->id,
            'schedule_id' => $schedule->id,
            'officer_name' => $officerA->name,
            'activity_title' => 'Pengawasan PES SE 2026',
            'activity_date' => '2026-11-23',
            'work_description' => 'Pengawasan lapangan A.',
            'expense_items' => [
                ['description' => 'Biaya translok dari Lasusua ke Batu Putih (P.P.) selama 1 hari', 'amount' => 170000],
                ['description' => 'Uang harian perjalanan dinas dalam kota lebih dari 8 jam (1 hari)', 'amount' => 150000],
            ],
            'status' => 'approved',
        ]);

        $repB = OfficerReport::create([
            'report_number' => 'LAP/2026/9102',
            'user_id' => $officerB->id,
            'schedule_id' => $schedule->id,
            'officer_name' => $officerB->name,
            'activity_title' => 'Pengawasan PES SE 2026',
            'activity_date' => '2026-11-24',
            'work_description' => 'Pengawasan lapangan B.',
            'expense_items' => [
                ['description' => 'Biaya translok dari Lasusua ke Pakue (P.P.) selama 1 hari', 'amount' => 170000],
            ],
            'status' => 'approved',
        ]);

        $repUnselected = OfficerReport::create([
            'report_number' => 'LAP/2026/9103',
            'user_id' => $officerB->id,
            'schedule_id' => $schedule->id,
            'officer_name' => $officerB->name,
            'activity_title' => 'Laporan Tidak Dicentang',
            'activity_date' => '2026-11-25',
            'work_description' => 'Tidak masuk nominatif.',
            'status' => 'approved',
        ]);

        $indexRes = $this->actingAs($this->admin)->get(route('admin.reports.index', ['schedule_id' => $schedule->id]));
        $indexRes->assertOk();
        $indexRes->assertSee('Download Daftar Nominatif');
        $indexRes->assertSee('Simpan / Tandai Nominatif');
        $indexRes->assertDontSee('nominatif-status-badge');

        $exportRes = $this->actingAs($this->admin)->post(route('admin.reports.nominatif.export'), [
            'report_ids' => [$repA->id, $repB->id],
            'title_text' => 'Daftar Penerima Perjalanan Pengawasan PES Edit Manual',
            'st_text' => 'Sesuai Surat Tugas Nomor B-1776/74080/KP.650/2026 Tanggal 2 November 2026',
            'program_text' => '(054.01.GG) Program Penyediaan dan Pelayanan Informasi Statistik',
            'kegiatan_text' => '(2902) Penyediaan dan Pengembangan Statistik Distribusi',
            'kro_text' => '(2902.BMA) Data dan Informasi Publik',
            'ro_text' => '(2902.BMA.006) Publikasi/Laporan Sensus Ekonomi',
            'komponen_text' => '(532) Post Enumeration Survey (PES) SE2026',
            'sub_komponen_text' => '(A) Tanpa Sub Komponen',
            'akun_text' => '(524113) Belanja Perjalanan Dinas Dalam Kota',
            'bulan_text' => 'November',
            'kabupaten_text' => 'Kolaka Utara',
            'mak_code' => '524113',
            'nomor_daftar' => '01',
            'signing_place_date' => 'Lasusua, 30 November 2026',
            'treasurer_name' => 'Nasrullah, A.Md.Stat.',
            'treasurer_nip' => '199406092022031007',
            'ppk_name' => 'Hidayatullah, SE',
            'ppk_nip' => '198510292011011009',
            'maker_name' => 'Zhasa Vashellya, S.Tr.Stat.',
            'maker_nip' => '200202142024122002',
            'rows' => [
                $repA->id => ['name' => $officerA->name, 'rate' => 320000, 'qty' => 1, 'pph' => 0, 'bank_name' => 'BRI', 'bank_account' => '729501000792508'],
                $repB->id => ['name' => $officerB->name, 'rate' => 170000, 'qty' => 1, 'pph' => 0, 'bank_name' => 'BRI', 'bank_account' => '214301003913505'],
            ],
        ]);

        $exportRes->assertOk();
        $exportRes->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $xlsxBinary = file_get_contents($exportRes->getFile()->getPathname());
        $this->assertNotFalse($xlsxBinary);
        $this->assertNotEmpty($xlsxBinary);
        $this->assertStringStartsWith("PK\x03\x04", $xlsxBinary);

        $tmpXlsx = tempnam(sys_get_temp_dir(), 'nom_test_') . '.xlsx';
        file_put_contents($tmpXlsx, $xlsxBinary);
        try {
            $zip = new \ZipArchive();
            $this->assertTrue($zip->open($tmpXlsx) === true);

            $expectedParts = [
                '[Content_Types].xml',
                '_rels/.rels',
                'xl/_rels/workbook.xml.rels',
                'xl/workbook.xml',
                'xl/styles.xml',
                'xl/sharedStrings.xml',
                'xl/worksheets/sheet1.xml',
            ];
            foreach ($expectedParts as $part) {
                $partXml = $zip->getFromName($part);
                $this->assertNotFalse($partXml, "Missing OOXML part: {$part}");
                $dom = new \DOMDocument();
                $this->assertTrue(@$dom->loadXML((string) $partXml), "Invalid XML in {$part}");
            }

            $contentTypesXml = (string) $zip->getFromName('[Content_Types].xml');
            $workbookXml = (string) $zip->getFromName('xl/workbook.xml');
            $stylesXml = (string) $zip->getFromName('xl/styles.xml');
            $sharedStringsXml = (string) $zip->getFromName('xl/sharedStrings.xml');
            $sheetXml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
            $zip->close();

            $this->assertStringContainsString('application/vnd.openxmlformats-package.relationships+xml', $contentTypesXml);
            $this->assertStringContainsString('honor petugas', $workbookXml);
            $this->assertStringContainsString('<cellStyles count="1">', $stylesXml);
            $this->assertStringContainsString('Daftar Penerima Perjalanan Pengawasan PES Edit Manual', $sharedStringsXml);
            $this->assertStringContainsString('Dini Amirul, S.ST', $sharedStringsXml);
            $this->assertStringContainsString('Kasmada, S.P.', $sharedStringsXml);
            $this->assertStringContainsString('729501000792508', $sharedStringsXml);
            $this->assertStringContainsString('(Empat Ratus Sembilan Puluh Ribu Rupiah)', $sharedStringsXml);
            $this->assertStringContainsString('E18*F18', $sheetXml);
            $this->assertStringContainsString('SUM(G18:G19)', $sheetXml);
            $this->assertStringContainsString('K13:L15', $sheetXml);
            $this->assertStringNotContainsString('L13:M15', $sheetXml);

            $sheetDom = new \DOMDocument();
            $sheetDom->loadXML($sheetXml);
            $stylesDom = new \DOMDocument();
            $stylesDom->loadXML($stylesXml);
            $ssDom = new \DOMDocument();
            $ssDom->loadXML($sharedStringsXml);

            $xfCount = $stylesDom->getElementsByTagName('cellXfs')->item(0)->getElementsByTagName('xf')->length;
            $stringCellCount = 0;
            foreach ($sheetDom->getElementsByTagName('c') as $cellNode) {
                if ($cellNode->hasAttribute('s')) {
                    $styleIdx = (int) $cellNode->getAttribute('s');
                    $this->assertGreaterThanOrEqual(0, $styleIdx);
                    $this->assertLessThan($xfCount, $styleIdx);
                }
                if ($cellNode->getAttribute('t') === 's') {
                    $stringCellCount++;
                }
            }

            $sstEl = $ssDom->documentElement;
            $this->assertSame((string) $stringCellCount, $sstEl->getAttribute('count'));
            $this->assertSame((string) $ssDom->getElementsByTagName('si')->length, $sstEl->getAttribute('uniqueCount'));

            // Verify merged cell ranges are non-overlapping
            $colToNum = static function (string $col): int {
                $n = 0;
                foreach (str_split($col) as $ch) {
                    $n = $n * 26 + (ord($ch) - 64);
                }
                return $n;
            };
            $occupied = [];
            foreach ($sheetDom->getElementsByTagName('mergeCell') as $mc) {
                $ref = $mc->getAttribute('ref');
                $this->assertMatchesRegularExpression('/^[A-Z]+\d+:[A-Z]+\d+$/', $ref);
                [$start, $end] = explode(':', $ref);
                preg_match('/^([A-Z]+)(\d+)$/', $start, $m1);
                preg_match('/^([A-Z]+)(\d+)$/', $end, $m2);
                for ($r = (int) $m1[2]; $r <= (int) $m2[2]; $r++) {
                    for ($c = $colToNum($m1[1]); $c <= $colToNum($m2[1]); $c++) {
                        $key = "{$c}:{$r}";
                        $this->assertArrayNotHasKey($key, $occupied, "Overlapping merge at {$key} ({$ref})");
                        $occupied[$key] = $ref;
                    }
                }
            }
        } finally {
            @unlink($tmpXlsx);
        }

        $this->assertTrue($repA->fresh()->is_nominatif_marked);
        $this->assertTrue($repB->fresh()->is_nominatif_marked);
        $this->assertFalse($repUnselected->fresh()->is_nominatif_marked);

        $afterRes = $this->actingAs($this->admin)->get(route('admin.reports.index', ['schedule_id' => $schedule->id]));
        $afterRes->assertOk();
        $afterRes->assertSee('nominatif-status-badge');
        $afterRes->assertSee('Nominatif');
        $afterRes->assertSee('unmarkSingleNominatif(' . $repA->id, false);
        $afterRes->assertSee('Batalkan Nominatif');

        // Single unmark via dedicated route
        $unmarkSingleRes = $this->actingAs($this->admin)->post(route('admin.reports.nominatif.unmark'), [
            'report_ids' => [$repA->id],
        ]);
        $unmarkSingleRes->assertRedirect();
        $unmarkSingleRes->assertSessionHas('success');

        $this->assertFalse($repA->fresh()->is_nominatif_marked);
        $this->assertTrue($repB->fresh()->is_nominatif_marked);

        // Bulk unmark via bulk-action route
        $unmarkBulkRes = $this->actingAs($this->admin)->post(route('admin.reports.bulk-action'), [
            'action' => 'unmark_nominatif',
            'report_ids' => [$repB->id],
        ]);
        $unmarkBulkRes->assertRedirect();
        $unmarkBulkRes->assertSessionHas('success');

        $this->assertFalse($repB->fresh()->is_nominatif_marked);

        $clearedRes = $this->actingAs($this->admin)->get(route('admin.reports.index', ['schedule_id' => $schedule->id]));
        $clearedRes->assertOk();
        $clearedRes->assertDontSee('nominatif-status-badge');
    }

    public function test_nominatif_marked_before_acc_unlocks_download_progressively_on_acc(): void
    {
        $officerA = User::factory()->create([
            'name' => 'Petugas Pra ACC Satu',
            'username' => 'pra_acc_1',
            'role' => 'petugas',
            'status' => 'active',
        ]);
        $officerB = User::factory()->create([
            'name' => 'Petugas Pra ACC Dua',
            'username' => 'pra_acc_2',
            'role' => 'petugas',
            'status' => 'active',
        ]);

        $rep1 = OfficerReport::create([
            'report_number' => 'LAP/2026/9201',
            'user_id' => $officerA->id,
            'officer_name' => $officerA->name,
            'activity_title' => 'Pengawasan Pra ACC',
            'activity_date' => '2026-12-08',
            'work_description' => 'Laporan 1 belum ACC.',
            'expense_items' => [
                ['description' => 'Biaya translok 1 hari', 'amount' => 170000],
            ],
            'status' => 'submitted',
        ]);

        $rep2 = OfficerReport::create([
            'report_number' => 'LAP/2026/9202',
            'user_id' => $officerB->id,
            'officer_name' => $officerB->name,
            'activity_title' => 'Pengawasan Pra ACC',
            'activity_date' => '2026-12-08',
            'work_description' => 'Laporan 2 belum ACC.',
            'expense_items' => [
                ['description' => 'Biaya translok 1 hari', 'amount' => 150000],
            ],
            'status' => 'submitted',
        ]);

        // 1. Admin saves/marks Daftar Nominatif before any report is ACC'd
        $saveRes = $this->actingAs($this->admin)->postJson(route('admin.reports.nominatif.save'), [
            'report_ids' => [$rep1->id, $rep2->id],
            'title_text' => 'Daftar Nominatif Pra ACC',
            'bulan_text' => 'Desember',
            'mak_code' => '524113',
            'rows' => [
                $rep1->id => ['name' => $officerA->name, 'rate' => 170000, 'qty' => 1, 'pph' => 0, 'bank_name' => 'BRI', 'bank_account' => '111111'],
                $rep2->id => ['name' => $officerB->name, 'rate' => 150000, 'qty' => 1, 'pph' => 0, 'bank_name' => 'BRI', 'bank_account' => '222222'],
            ],
        ]);
        $saveRes->assertOk()->assertJsonPath('success', true)->assertJsonPath('ready_count', 0)->assertJsonPath('pending_acc_count', 2);
        $batchId = (string) $saveRes->json('batch_id');
        $this->assertNotEmpty($batchId);

        $this->assertTrue($rep1->fresh()->is_nominatif_marked);
        $this->assertTrue($rep2->fresh()->is_nominatif_marked);

        // Index marks both reports with Nominatif badge without duplicating a second list panel
        $beforeAccPage = $this->actingAs($this->admin)->get(route('admin.reports.index'));
        $beforeAccPage->assertOk();
        $beforeAccPage->assertSee('nominatif-status-badge');
        $beforeAccPage->assertDontSee('Daftar Nominatif Tersimpan');

        $blockedTopDownload = $this->actingAs($this->admin)->get(route('admin.reports.nominatif.download'));
        $blockedTopDownload->assertRedirect();
        $blockedTopDownload->assertSessionHas('warning');

        $blockedDownload = $this->actingAs($this->admin)->get(route('admin.reports.nominatif.download-batch', $batchId));
        $blockedDownload->assertRedirect();
        $blockedDownload->assertSessionHas('warning');

        $blockedDirectExport = $this->actingAs($this->admin)->postJson(route('admin.reports.nominatif.export'), [
            'batch_id' => $batchId,
            'report_ids' => [$rep1->id, $rep2->id],
            'title_text' => 'Daftar Nominatif Pra ACC',
        ]);
        $blockedDirectExport->assertStatus(422);

        // 2. Admin ACCs only rep1 -> top button Download Daftar Nominatif now yields Excel with ONLY rep1 & saved meta
        $acc1Res = $this->actingAs($this->admin)->patch(route('admin.reports.approve', $rep1));
        $acc1Res->assertRedirect();
        $acc1Res->assertSessionHas('nominatif_ready_batches');

        $topDl1 = $this->actingAs($this->admin)->get(route('admin.reports.nominatif.download'));
        $topDl1->assertOk();
        $zip1 = new \ZipArchive();
        $this->assertTrue($zip1->open($topDl1->getFile()->getPathname()) === true);
        $ss1 = (string) $zip1->getFromName('xl/sharedStrings.xml');
        $zip1->close();
        $this->assertStringContainsString('Daftar Nominatif Pra ACC', $ss1);
        $this->assertStringContainsString('Petugas Pra ACC Satu', $ss1);
        $this->assertStringNotContainsString('Petugas Pra ACC Dua', $ss1);

        // 3. Admin ACCs rep2 -> top button Download Daftar Nominatif now includes BOTH rep1 & rep2
        $this->actingAs($this->admin)->patch(route('admin.reports.approve', $rep2))
            ->assertRedirect()
            ->assertSessionHas('nominatif_ready_batches');

        $topDl2 = $this->actingAs($this->admin)->get(route('admin.reports.nominatif.download'));
        $topDl2->assertOk();
        $zip2 = new \ZipArchive();
        $this->assertTrue($zip2->open($topDl2->getFile()->getPathname()) === true);
        $ss2 = (string) $zip2->getFromName('xl/sharedStrings.xml');
        $zip2->close();
        $this->assertStringContainsString('Petugas Pra ACC Satu', $ss2);
        $this->assertStringContainsString('Petugas Pra ACC Dua', $ss2);

        // 4. Unmarking rep2 removes rep2 from subsequent top-button download while keeping rep1
        $this->actingAs($this->admin)->post(route('admin.reports.nominatif.unmark'), ['report_ids' => [$rep2->id]]);
        $topDl3 = $this->actingAs($this->admin)->get(route('admin.reports.nominatif.download'));
        $topDl3->assertOk();
        $zip3 = new \ZipArchive();
        $this->assertTrue($zip3->open($topDl3->getFile()->getPathname()) === true);
        $ss3 = (string) $zip3->getFromName('xl/sharedStrings.xml');
        $zip3->close();
        $this->assertStringContainsString('Petugas Pra ACC Satu', $ss3);
        $this->assertStringNotContainsString('Petugas Pra ACC Dua', $ss3);

        // 5. Deleting saved batch clears remaining nominatif mark
        $this->actingAs($this->admin)->delete(route('admin.reports.nominatif.delete-batch', $batchId))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertFalse($rep1->fresh()->is_nominatif_marked);
    }

    public function test_admin_reports_status_filter_supports_belum_nominatif_and_sudah_nominatif(): void
    {
        $officer = User::where('username', 'test_officer_rep')->firstOrFail();

        $approvedNoNom = OfficerReport::create([
            'report_number' => 'LAP/2026/9301',
            'user_id' => $officer->id,
            'officer_name' => $officer->name,
            'activity_title' => 'Laporan ACC Belum Nominatif',
            'activity_date' => '2026-12-08',
            'work_description' => 'Sudah ACC namun belum masuk nominatif.',
            'status' => 'approved',
            'is_nominatif' => false,
        ]);

        $approvedWithNom = OfficerReport::create([
            'report_number' => 'LAP/2026/9302',
            'user_id' => $officer->id,
            'officer_name' => $officer->name,
            'activity_title' => 'Laporan ACC Sudah Nominatif',
            'activity_date' => '2026-12-08',
            'work_description' => 'Sudah ACC dan sudah masuk nominatif.',
            'status' => 'approved',
            'is_nominatif' => true,
        ]);

        $submittedWithNom = OfficerReport::create([
            'report_number' => 'LAP/2026/9303',
            'user_id' => $officer->id,
            'officer_name' => $officer->name,
            'activity_title' => 'Laporan Diajukan Bertanda Nominatif',
            'activity_date' => '2026-12-08',
            'work_description' => 'Belum ACC meski sudah ditandai nominatif.',
            'status' => 'submitted',
            'is_nominatif' => true,
        ]);

        // Filter Belum Nominatif: hanya yang sudah ACC dan belum nominatif
        $resBelum = $this->actingAs($this->admin)->get(route('admin.reports.index', ['status' => 'belum_nominatif']));
        $resBelum->assertOk();
        $resBelum->assertSee('LAP/2026/9301');
        $resBelum->assertDontSee('LAP/2026/9302');
        $resBelum->assertDontSee('LAP/2026/9303');

        // Filter Sudah Nominatif: hanya yang sudah ACC dan sudah nominatif
        $resSudah = $this->actingAs($this->admin)->get(route('admin.reports.index', ['status' => 'sudah_nominatif']));
        $resSudah->assertOk();
        $resSudah->assertSee('LAP/2026/9302');
        $resSudah->assertDontSee('LAP/2026/9301');
        $resSudah->assertDontSee('LAP/2026/9303');
    }
}
