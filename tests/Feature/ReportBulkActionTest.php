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
}
