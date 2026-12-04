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
        $this->assertSoftDeleted('officer_reports', ['id' => $this->report1->id]);
        $this->assertSoftDeleted('officer_reports', ['id' => $this->report2->id]);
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
}
