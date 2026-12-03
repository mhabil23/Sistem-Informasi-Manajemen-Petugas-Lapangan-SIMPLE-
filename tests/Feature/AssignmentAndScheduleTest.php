<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\AssignmentOfficer;
use App\Models\OfficerReport;
use App\Models\Schedule;
use App\Models\ScheduleOfficer;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssignmentAndScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_can_view_assignments_index(): void
    {
        $admin = User::where('role', 'admin')->first();

        $response = $this->actingAs($admin)->get(route('admin.assignments.index'));
        $response->assertStatus(200);
        $response->assertSee('Kegiatan');
        $response->assertSee('kegiatan terdaftar');
        $response->assertSee('Buat Kegiatan Baru');
        $response->assertDontSee('-- Status Tampil (Petugas) --');
        $response->assertDontSee('name="visibility_status"', false);
        $response->assertDontSee('<i class="bi bi-pie-chart-fill me-1 text-success"></i> Sampel', false);
        $response->assertDontSee('> Sampel</th>', false);
    }

    public function test_admin_can_create_assignment(): void
    {
        $admin = User::where('role', 'admin')->first();
        $officer = User::where('role', 'petugas')->first();

        $response = $this->actingAs($admin)->post(route('admin.assignments.store'), [
            'title' => 'Verifikasi Lapangan Usaha Agribisnis 2026',
            'description' => 'Pendataan terpadu petani dan UMKM lokal.',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
            'location' => 'Kecamatan Makmur',
            'status' => 'ongoing',
            'officer_ids' => [$officer->id],
        ]);

        $this->assertDatabaseHas('assignments', [
            'title' => 'Verifikasi Lapangan Usaha Agribisnis 2026',
            'location' => 'Kecamatan Makmur',
        ]);

        $createdAssignment = Assignment::where('title', 'Verifikasi Lapangan Usaha Agribisnis 2026')->first();
        $response->assertRedirect(route('admin.assignments.show', $createdAssignment));

        $this->assertDatabaseHas('assignment_officers', [
            'assignment_id' => $createdAssignment->id,
            'user_id' => $officer->id,
        ]);
    }

    public function test_admin_can_assign_officer_with_specific_task(): void
    {
        $admin = User::where('role', 'admin')->first();
        $assignment = Assignment::first();
        $officer = User::where('role', 'petugas')->orderBy('id', 'desc')->first();

        // Remove if already assigned to test clean assignment
        AssignmentOfficer::where('assignment_id', $assignment->id)->where('user_id', $officer->id)->delete();

        $response = $this->actingAs($admin)->post(route('admin.assignments.officers.assign', $assignment), [
            'user_id' => $officer->id,
            'specific_task' => 'Pendataan 20 responden di Desa Makmur Blok Barat.',
            'progress_notes' => 'Siap mulai besok pagi.',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('assignment_officers', [
            'assignment_id' => $assignment->id,
            'user_id' => $officer->id,
            'specific_task' => 'Pendataan 20 responden di Desa Makmur Blok Barat.',
        ]);
    }

    public function test_petugas_can_view_assigned_tasks_and_update_progress(): void
    {
        $officer = User::where('role', 'petugas')->first();
        $task = AssignmentOfficer::where('user_id', $officer->id)->first();

        $response = $this->actingAs($officer)->get(route('petugas.assignments.index'));
        $response->assertStatus(200);
        $response->assertSee('Daftar Penugasan Kegiatan');

        $updateResponse = $this->actingAs($officer)->put(route('petugas.assignments.progress.update', $task), [
            'status' => 'in_progress',
            'progress_notes' => '10 kuesioner berhasil diselesaikan hari ini.',
        ]);

        $updateResponse->assertSessionHas('success');
        $this->assertEquals('in_progress', $task->fresh()->status);
        $this->assertEquals('10 kuesioner berhasil diselesaikan hari ini.', $task->fresh()->progress_notes);
    }

    public function test_admin_can_manage_schedules(): void
    {
        $admin = User::where('role', 'admin')->first();
        $officer = User::where('role', 'petugas')->first();

        $createResponse = $this->actingAs($admin)->post(route('admin.schedules.store'), [
            'title' => 'Rapat Evaluasi Mingguan Petugas',
            'officer_id' => $officer->id,
            'start_time' => now()->addDays(2)->setTime(9, 0)->format('Y-m-d H:i:s'),
            'end_time' => now()->addDays(2)->setTime(11, 0)->format('Y-m-d H:i:s'),
            'origin_location' => 'Kantor BPS Kolaka Utara',
            'destination_location' => 'Kecamatan Lasusua',
            'status' => 'scheduled',
            'sample_quota' => 30,
            'sample_unit' => 'Rumah Tangga',
            'perjadin_quota' => 1,
            'perjadin_unit' => 'OK',
        ]);

        $createResponse->assertRedirect(route('admin.schedules.index'));
        $this->assertDatabaseHas('schedules', [
            'title' => 'Rapat Evaluasi Mingguan Petugas',
            'officer_id' => $officer->id,
            'origin_location' => 'Kantor BPS Kolaka Utara',
            'destination_location' => 'Kecamatan Lasusua',
            'sample_quota' => 30,
            'sample_unit' => 'Rumah Tangga',
            'perjadin_quota' => 1,
            'perjadin_unit' => 'OK',
        ]);

        $createdSchedule = Schedule::where('title', 'Rapat Evaluasi Mingguan Petugas')->firstOrFail();

        $response = $this->actingAs($admin)->get(route('admin.schedules.index'));
        $response->assertStatus(200);
        $response->assertSee('Jadwal Kegiatan');
        $response->assertSee('btn-detail');
        $response->assertSee(route('admin.schedules.show', $createdSchedule));
        $response->assertDontSee('Status Petugas pada agenda ini');
        $response->assertDontSee('-- Pilih Status Petugas --');
        $response->assertDontSee('STATUS PETUGAS');
        $response->assertDontSee('Upload Excel Jadwal');
        $response->assertDontSee('uploadScheduleExcelModal');
        $response->assertDontSee('importScheduleExcelForm');

        // Test dedicated show page (halaman baru detail jadwal)
        $showResponse = $this->actingAs($admin)->get(route('admin.schedules.show', $createdSchedule));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Detail Jadwal &amp; Rincian Jatah Lapangan', false);
        $showResponse->assertSee('Jumlah Sampel');
        $showResponse->assertSee('Satuan Sampel');
        $showResponse->assertSee('Jumlah Perjadin');
        $showResponse->assertSee('Satuan Perjadin');
        $showResponse->assertSee('Rapat Evaluasi Mingguan Petugas');
        $showResponse->assertSee('Kantor BPS Kolaka Utara');
        $showResponse->assertSee('Kecamatan Lasusua');
        $showResponse->assertSee('30');
        $showResponse->assertSee('Rumah Tangga');
        $showResponse->assertSee('Kembali ke Jadwal Kegiatan');

        // Test alokasi & manajemen jatah per petugas pada jadwal
        $scheduleOfficer = \App\Models\ScheduleOfficer::where('schedule_id', $createdSchedule->id)->where('user_id', $officer->id)->firstOrFail();
        $this->assertEquals(30, $scheduleOfficer->sample_quota);
        $this->assertEquals(1, $scheduleOfficer->perjadin_quota);

        // Test Admin mengubah / meng-nol-kan (0) jatah petugas saat organik batal turun
        $zeroQuotaResponse = $this->actingAs($admin)->put(route('admin.schedules.officers.update', [$createdSchedule, $scheduleOfficer]), [
            'sample_quota' => 0,
            'sample_unit' => 'Rumah Tangga',
            'perjadin_quota' => 0,
            'perjadin_unit' => 'OK',
            'is_active' => 1,
            'notes' => 'Organik batal turun lapangan.',
        ]);
        $zeroQuotaResponse->assertSessionHas('success');
        $this->assertDatabaseHas('schedule_officers', [
            'id' => $scheduleOfficer->id,
            'sample_quota' => 0,
            'perjadin_quota' => 0,
        ]);
        $this->assertTrue($scheduleOfficer->fresh()->isZeroQuota());

        // Test toggle aktif status petugas pada jadwal
        $this->actingAs($admin)->patch(route('admin.schedules.officers.toggle-active', [$createdSchedule, $scheduleOfficer]))
             ->assertSessionHas('success');
        $this->assertFalse($scheduleOfficer->fresh()->is_active);

        // Test update can change/zero out schedule header quotas
        $updateResponse = $this->actingAs($admin)->put(route('admin.schedules.update', $createdSchedule), [
            'title' => 'Rapat Evaluasi Mingguan Petugas (Updated)',
            'officer_id' => $officer->id,
            'start_time' => now()->addDays(2)->setTime(9, 0)->format('Y-m-d H:i:s'),
            'end_time' => now()->addDays(2)->setTime(11, 0)->format('Y-m-d H:i:s'),
            'origin_location' => 'Kantor BPS Kolaka Utara',
            'destination_location' => 'Desa Lambai',
            'status' => 'scheduled',
            'sample_quota' => 0,
            'sample_unit' => 'Keluarga',
            'perjadin_quota' => 0,
            'perjadin_unit' => 'OP',
        ]);

        $updateResponse->assertSessionHas('success');
        $this->assertDatabaseHas('schedules', [
            'id' => $createdSchedule->id,
            'destination_location' => 'Desa Lambai',
            'sample_quota' => 0,
            'sample_unit' => 'Keluarga',
            'perjadin_quota' => 0,
            'perjadin_unit' => 'OP',
        ]);
    }

    public function test_schedule_add_officers_modal_lists_only_organic_officers_and_can_add_them(): void
    {
        $admin = User::where('role', 'admin')->first();
        $pegawai = User::where('role', 'pegawai')->first();
        $mitra = User::where('role', 'petugas')->first();

        $schedule = Schedule::create([
            'title' => 'Supervisi Lapangan Sakernas',
            'start_time' => now()->addDays(3)->setTime(8, 0),
            'end_time' => now()->addDays(3)->setTime(16, 0),
            'location' => 'Kantor BPS Kolaka Utara → Kecamatan Pakue',
            'origin_location' => 'Kantor BPS Kolaka Utara',
            'destination_location' => 'Kecamatan Pakue',
            'status' => 'scheduled',
            'sample_quota' => 20,
            'sample_unit' => 'Rumah Tangga',
            'perjadin_quota' => 1,
            'perjadin_unit' => 'OK',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.schedules.show', $schedule));
        $response->assertStatus(200);

        // Assert label sesuai instruksi user
        $response->assertSee('Pilih Satuan Pegawai Organik');
        $response->assertDontSee('Pilih Satuan Petugas / Pegawai Organik');
        $response->assertSee('DAFTAR PEGAWAI ORGANIK BPS');

        // Pastikan nama pegawai organik muncul
        if ($pegawai) {
            $response->assertSee($pegawai->name);
        }

        // Test submit penambahan pegawai organik ke jadwal
        $addResponse = $this->actingAs($admin)->post(route('admin.schedules.officers.store', $schedule), [
            'officer_mode' => 'specific',
            'user_ids' => [$pegawai->id],
            'sample_quota' => 25,
            'sample_unit' => 'Rumah Tangga',
            'perjadin_quota' => 1,
            'perjadin_unit' => 'OK',
        ]);

        $addResponse->assertSessionHas('success');
        $this->assertDatabaseHas('schedule_officers', [
            'schedule_id' => $schedule->id,
            'user_id' => $pegawai->id,
            'member_type' => 'organik',
            'sample_quota' => 25,
            'perjadin_quota' => 1,
            'is_active' => true,
        ]);

        $showAfter = $this->actingAs($admin)->get(route('admin.schedules.show', $schedule));
        $showAfter->assertStatus(200);
        $showAfter->assertSee('Jumlah Sampel');
        $showAfter->assertSee('Satuan Sampel');
        $showAfter->assertSee('Jumlah Perjadin');
        $showAfter->assertSee('Satuan Perjadin');
        $showAfter->assertDontSee('Tugas Survei');
    }

    public function test_petugas_can_view_own_schedules(): void
    {
        $officer = User::where('role', 'petugas')->first();
        $assignment = Assignment::first();

        Schedule::create([
            'title' => 'Identifikasi Sampel SPKRT Triwulan 1 2027',
            'assignment_id' => $assignment?->id,
            'officer_id' => $officer->id,
            'start_time' => now()->addDays(1)->setTime(8, 30),
            'end_time' => now()->addDays(1)->setTime(11, 30),
            'location' => 'Wilayah Tugas Masing-Masing',
            'status' => 'scheduled',
            'officer_status' => 'active',
        ]);

        Schedule::create([
            'title' => 'Briefing Khusus Petugas',
            'officer_id' => $officer->id,
            'start_time' => now()->addDay()->setTime(9, 0),
            'end_time' => now()->addDay()->setTime(11, 0),
            'location' => 'Kantor BPS',
            'status' => 'scheduled',
            'officer_status' => 'active',
        ]);

        $response = $this->actingAs($officer)->get(route('petugas.schedules.index'));
        $response->assertStatus(200);
        $response->assertSee('Agenda Lapangan Saya');
        $response->assertSee('Briefing Khusus Petugas');
        $response->assertDontSee('Aktif Bertugas');
        $response->assertDontSee('Status Penugasan Anda');
        $response->assertSee('Identifikasi Sampel SPKRT Triwulan 1 2027');
        $response->assertSee('schedule-card-header', false);
        $response->assertSee('schedule-badges', false);
    }

    public function test_show_assignment_renders_cleanly_even_if_assigned_officer_user_is_soft_deleted(): void
    {
        $admin = User::where('role', 'admin')->first();
        $assignment = Assignment::first();

        $tempUser = User::create([
            'name' => 'Petugas Sementara',
            'username' => 'petugas.sementara',
            'email' => 'sementara@bps.go.id',
            'password' => \Illuminate\Support\Facades\Hash::make('password'),
            'role' => 'petugas',
            'status' => 'active',
        ]);

        AssignmentOfficer::create([
            'assignment_id' => $assignment->id,
            'user_id' => $tempUser->id,
            'specific_task' => 'Tugas Pengawasan Lapangan',
            'status' => 'pending',
        ]);

        // Soft delete the user
        $tempUser->delete();
        $this->assertSoftDeleted('users', ['id' => $tempUser->id]);

        $response = $this->actingAs($admin)->get(route('admin.assignments.show', $assignment));
        $response->assertStatus(200);
        $response->assertSee('Petugas Sementara');
    }

    public function test_admin_can_download_schedule_excel_and_csv_templates(): void
    {
        $admin = User::where('role', 'admin')->first();

        $csvResponse = $this->actingAs($admin)->get(route('admin.schedules.template.download', ['format' => 'csv']));
        $csvResponse->assertStatus(200);
        $csvResponse->assertHeader('Content-Type', 'text/csv; charset=utf-8');

        $xlsxResponse = $this->actingAs($admin)->get(route('admin.schedules.template.download', ['format' => 'xlsx']));
        $xlsxResponse->assertStatus(200);
        $xlsxResponse->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_admin_can_preview_and_import_schedules_from_excel_file(): void
    {
        $admin = User::where('role', 'admin')->first();
        $officer = User::where('role', 'petugas')->first();
        $assignment = Assignment::first();

        $csvContent = "NO,Nama Agenda,Kegiatan Terkait,Petugas Terkait,Waktu Mulai,Waktu Selesai,Lokasi / Tempat,Status,Catatan / Perlengkapan\n";
        $csvContent .= "1,\"Briefing Lapangan Sensus SPKI\",\"{$assignment->title}\",\"{$officer->name}\",\"2026-11-21 08:30\",\"2026-11-21 11:30\",\"Ruang Rapat Utama\",\"Terjadwal\",\"Bawa dokumen sensus\"\n";
        $csvContent .= "2,\"Pencacahan Serentak Kolaka Utara\",\"{$assignment->title}\",\"-- Seluruh Petugas --\",\"2026-11-22 09:00\",\"2026-11-22 15:00\",\"Kecamatan Lasusua\",\"Terjadwal\",\"Target 20 rumah tangga\"\n";

        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('jadwal_kegiatan.csv', $csvContent);

        // 1. Preview AJAX Endpoint
        $previewResponse = $this->actingAs($admin)->post(route('admin.schedules.preview-excel'), [
            'excel_file' => $file,
        ]);

        $previewResponse->assertStatus(200);
        $previewResponse->assertJson([
            'success' => true,
            'count' => 2,
        ]);
        $data = $previewResponse->json('schedules');
        $this->assertEquals('Briefing Lapangan Sensus SPKI', $data[0]['title']);
        $this->assertEquals($assignment->id, $data[0]['assignment_id']);
        $this->assertEquals($officer->id, $data[0]['officer_id']);

        // 2. Import Endpoint
        $importResponse = $this->actingAs($admin)->post(route('admin.schedules.import-excel'), [
            'excel_file' => $file,
            'import_mode' => 'append',
        ]);

        $importResponse->assertRedirect(route('admin.schedules.index'));
        $this->assertDatabaseHas('schedules', [
            'title' => 'Briefing Lapangan Sensus SPKI',
            'assignment_id' => $assignment->id,
            'officer_id' => $officer->id,
            'location' => 'Ruang Rapat Utama',
        ]);
        $this->assertDatabaseHas('schedules', [
            'title' => 'Pencacahan Serentak Kolaka Utara',
            'assignment_id' => $assignment->id,
            'officer_id' => null,
            'location' => 'Kecamatan Lasusua',
        ]);
    }

    public function test_admin_can_create_surveys_with_two_or_three_activity_roles(): void
    {
        $admin = User::where('role', 'admin')->first();

        // 2-role survey (PPL + PML)
        $this->actingAs($admin)->post(route('admin.assignments.store'), [
            'title' => 'Survei Dua Role 2026',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(7)->toDateString(),
            'location' => 'Kecamatan Lasusua',
            'status' => 'ongoing',
            'activity_roles' => ['PPL', 'PML'],
        ])->assertRedirect();

        $twoRoleSurvey = Assignment::where('title', 'Survei Dua Role 2026')->firstOrFail();
        $this->assertSame(['PPL', 'PML'], $twoRoleSurvey->configured_roles);

        // 3-role survey (SPKRT: PPL + PML + Pengawas Kabupaten)
        $this->actingAs($admin)->post(route('admin.assignments.store'), [
            'title' => 'Survei SPKRT Tiga Role 2026',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(14)->toDateString(),
            'location' => 'Kabupaten Kolaka Utara',
            'status' => 'ongoing',
            'activity_roles' => ['PPL', 'PML', 'Pengawas Kabupaten'],
        ])->assertRedirect();

        $threeRoleSurvey = Assignment::where('title', 'Survei SPKRT Tiga Role 2026')->firstOrFail();
        $this->assertSame(['PPL', 'PML', 'Pengawas Kabupaten'], $threeRoleSurvey->configured_roles);
    }

    public function test_admin_can_assign_and_update_officer_with_multiple_roles_and_view_role_badges(): void
    {
        $admin = User::where('role', 'admin')->first();
        $officer = User::where('role', 'petugas')->orderBy('id', 'desc')->first();

        $assignment = Assignment::create([
            'title' => 'Pendataan SPKRT Multi-Role',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(14)->toDateString(),
            'location' => 'Kabupaten Kolaka Utara',
            'activity_roles' => ['PPL', 'PML', 'Pengawas Kabupaten'],
            'status' => 'ongoing',
            'created_by' => $admin->id,
        ]);

        // Assign member with 2 roles simultaneously
        $this->actingAs($admin)->post(route('admin.assignments.officers.assign', $assignment), [
            'user_id' => $officer->id,
            'activity_roles' => ['PPL', 'PML'],
            'specific_task' => 'Mitra/ PPL & PML Kecamatan Lasusua',
        ])->assertSessionHas('success');

        $record = AssignmentOfficer::where('assignment_id', $assignment->id)
            ->where('user_id', $officer->id)
            ->firstOrFail();

        $this->assertSame(['PPL', 'PML'], $record->roles_list);
        $this->assertSame('PPL, PML', $record->activity_role);
        $this->assertTrue($record->hasRole('PPL'));
        $this->assertTrue($record->hasRole('PML'));

        // Update member to include Pengawas Kabupaten too (3 roles simultaneously)
        $this->actingAs($admin)->put(route('admin.assignments.officers.update', [$assignment, $record]), [
            'activity_roles' => ['PPL', 'PML', 'Pengawas Kabupaten'],
            'specific_task' => 'Koordinator PPL, PML & Pengawas Kabupaten',
            'status' => 'in_progress',
            'progress_notes' => 'Berjalan lancar.',
        ])->assertSessionHas('success');

        $record->refresh();
        $this->assertSame(['PPL', 'PML', 'Pengawas Kabupaten'], $record->roles_list);
        $this->assertSame('PPL, PML, Pengawas Kabupaten', $record->activity_role);

        // Admin show page renders Role (Mitra/Organik) and Tugas Spesifik (PPL, PML, Pengawas Kab.)
        $showRes = $this->actingAs($admin)->get(route('admin.assignments.show', $assignment));
        $showRes->assertOk();
        $showRes->assertSee('Petugas Lapangan');
        $showRes->assertSee('Status');
        $showRes->assertSee('Role');
        $showRes->assertSee('Mitra');
        $showRes->assertSee('PPL');
        $showRes->assertSee('PML');
        $showRes->assertSee('Pengawas Kab.');
        $showRes->assertSee('STATUS PETUGAS');
        $showRes->assertSee('ROLE PETUGAS');

        // Admin can also switch member_type to Organik directly
        $this->actingAs($admin)->put(route('admin.assignments.officers.update', [$assignment, $record]), [
            'member_type' => 'Organik',
            'activity_roles' => ['PML', 'Pengawas Kabupaten'],
            'specific_task' => '',
            'status' => 'in_progress',
        ])->assertSessionHas('success');

        $record->refresh();
        $this->assertSame('Organik', $record->member_type);
        $this->assertSame(['PML', 'Pengawas Kabupaten'], $record->roles_list);
        $this->assertSame('PML, Pengawas Kabupaten', $record->specific_task);

        $this->actingAs($admin)
            ->get(route('admin.assignments.show', $assignment))
            ->assertOk()
            ->assertSee('Organik');

        // Petugas tugas page also renders their assigned multi-role badges
        $petugasRes = $this->actingAs($officer)->get(route('petugas.assignments.index'));
        $petugasRes->assertOk();
        $petugasRes->assertSee('Pengawas Kab.');
    }

    public function test_role_inference_maps_legacy_task_labels_accurately(): void
    {
        $this->assertSame(
            ['PPL'],
            AssignmentOfficer::resolveRolesForRow(null, 'PCL', 'Mitra/ PPL', 'petugas', null)
        );
        $this->assertSame(
            ['PML'],
            AssignmentOfficer::resolveRolesForRow(null, 'PCL', 'Mitra/ PML', 'pegawai', null)
        );
        $this->assertSame(
            ['Pengawas Kabupaten'],
            AssignmentOfficer::resolveRolesForRow(null, 'PCL', 'Statistisi Ahli Pertama BPS Kabupaten Kolaka Utara', 'petugas', null)
        );
        $this->assertSame(
            'Mitra',
            AssignmentOfficer::resolveMemberType(null, 'Mitra/ PML', ['PML'], 'pegawai', null, null)
        );
        $this->assertSame(
            'Organik',
            AssignmentOfficer::resolveMemberType(null, 'Statistisi Ahli Pertama BPS Kabupaten Kolaka Utara', ['Pengawas Kabupaten'], 'petugas', null, null)
        );
    }

    public function test_admin_can_toggle_officer_active_status_and_hide_inactive_assignment_from_petugas(): void
    {
        $admin = User::where('role', 'admin')->first();
        $officer = User::where('role', 'petugas')->orderBy('id', 'desc')->first();

        $assignment = Assignment::create([
            'title' => 'Survei Keaktifan Tim 2026',
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
            'location' => 'Kecamatan Lasusua',
            'status' => 'ongoing',
            'is_enabled_by_admin' => true,
            'created_by' => $admin->id,
        ]);

        $member = AssignmentOfficer::create([
            'assignment_id' => $assignment->id,
            'user_id' => $officer->id,
            'specific_task' => 'Pencacah Lapangan',
            'activity_roles' => ['PPL'],
            'status' => 'in_progress',
        ]);

        $this->assertTrue($member->fresh()->is_active);

        // Initially visible on admin show (Aktif) and on petugas dashboard + assignments
        $this->actingAs($admin)
            ->get(route('admin.assignments.show', $assignment))
            ->assertOk()
            ->assertSee('Keaktifan')
            ->assertSee('Aktif');

        $this->actingAs($officer)
            ->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertSee('Survei Keaktifan Tim 2026');

        $this->actingAs($officer)
            ->get(route('petugas.assignments.index'))
            ->assertOk()
            ->assertSee('Survei Keaktifan Tim 2026');

        // Admin deactivates officer on this survey
        $this->actingAs($admin)
            ->patch(route('admin.assignments.officers.toggle-active', [$assignment, $member]))
            ->assertSessionHas('success');

        $this->assertFalse($member->fresh()->is_active);

        // Admin table still shows member with Tidak Aktif status
        $this->actingAs($admin)
            ->get(route('admin.assignments.show', $assignment))
            ->assertOk()
            ->assertSee($officer->name)
            ->assertSee('Tidak Aktif');

        // Inactive assignment disappears from Petugas dashboard & tugas list, and officer cannot update progress on it
        $this->actingAs($officer)
            ->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertDontSee('Survei Keaktifan Tim 2026');

        $this->actingAs($officer)
            ->get(route('petugas.assignments.index'))
            ->assertOk()
            ->assertDontSee('Survei Keaktifan Tim 2026');

        $this->actingAs($officer)
            ->put(route('petugas.assignments.progress.update', $member), [
                'status' => 'completed',
            ])
            ->assertSessionHas('error');

        // Admin reactivates via Edit Modal update endpoint
        $this->actingAs($admin)
            ->put(route('admin.assignments.officers.update', [$assignment, $member]), [
                'specific_task' => 'Pencacah Lapangan',
                'activity_roles' => ['PPL'],
                'is_active' => '1',
                'status' => 'in_progress',
            ])
            ->assertSessionHas('success');

        $this->assertTrue($member->fresh()->is_active);
        $this->actingAs($officer)
            ->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertSee('Survei Keaktifan Tim 2026');
    }

    public function test_petugas_reports_auto_fill_and_quota_locking_from_schedule(): void
    {
        $officer = User::where('role', 'petugas')->first();
        $admin = User::where('role', 'admin')->first();

        $assignment = Assignment::create([
            'title' => 'Sensus Pertanian Uji Coba 2026',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
            'location' => 'Kecamatan Pakue',
            'status' => 'ongoing',
            'is_enabled_by_admin' => true,
            'created_by' => $admin->id,
        ]);

        AssignmentOfficer::create([
            'assignment_id' => $assignment->id,
            'user_id' => $officer->id,
            'status' => 'in_progress',
        ]);

        // 1. Jadwal dengan satuan OK dan kuota perjadin = 1
        $scheduleOk = Schedule::create([
            'title' => 'Pencacahan Lapangan Sensus Pertanian',
            'assignment_id' => $assignment->id,
            'start_time' => now()->addDay(),
            'end_time' => now()->addDays(2),
            'location' => 'Kecamatan Pakue',
            'origin_location' => 'Kantor BPS Kabupaten Kolaka Utara',
            'destination_location' => 'Kecamatan Pakue',
            'perjadin_quota' => 1,
            'perjadin_unit' => 'OK',
            'status' => 'scheduled',
        ]);

        \App\Models\ScheduleOfficer::create([
            'schedule_id' => $scheduleOk->id,
            'user_id' => $officer->id,
            'perjadin_quota' => 1,
            'perjadin_unit' => 'OK',
            'is_active' => true,
        ]);

        // 2. Jadwal dengan satuan OP (>8 jam)
        $scheduleOp = Schedule::create([
            'title' => 'Supervisi Wilayah Terluar Sensus',
            'assignment_id' => $assignment->id,
            'start_time' => now()->addDays(3),
            'end_time' => now()->addDays(4),
            'location' => 'Kecamatan Wawo',
            'origin_location' => 'Kantor BPS Kabupaten Kolaka Utara',
            'destination_location' => 'Kecamatan Wawo',
            'perjadin_quota' => 2,
            'perjadin_unit' => 'OP',
            'status' => 'scheduled',
        ]);

        \App\Models\ScheduleOfficer::create([
            'schedule_id' => $scheduleOp->id,
            'user_id' => $officer->id,
            'perjadin_quota' => 2,
            'perjadin_unit' => 'OP',
            'is_active' => true,
        ]);

        // Check index view data has correct narrative formats
        $response = $this->actingAs($officer)->get(route('petugas.reports.index'));
        $response->assertOk();

        $mySchedules = $response->viewData('mySchedules');
        $this->assertNotEmpty($mySchedules);

        $okData = collect($mySchedules)->firstWhere('id', $scheduleOk->id);
        $this->assertNotNull($okData);
        $this->assertEquals(1, $okData['perjadin_quota']);
        $this->assertEquals(1, $okData['remaining_quota']);
        $this->assertFalse($okData['is_locked']);
        $this->assertStringContainsString('Perjalanan Dinas Biasa dalam kota sampai dengan 8 jam dalam rangka', $okData['purpose_narrative']);

        $opData = collect($mySchedules)->firstWhere('id', $scheduleOp->id);
        $this->assertNotNull($opData);
        $this->assertEquals('OP', $opData['perjadin_unit']);
        $this->assertStringContainsString('Perjalanan Dinas Biasa dalam kota lebih dari 8 jam dalam rangka', $opData['purpose_narrative']);

        // Submit 1st report on schedule OK (should succeed)
        $reportData = [
            'assignment_id' => $assignment->id,
            'schedule_id' => $scheduleOk->id,
            'activity_date' => now()->addDay()->toDateString(),
            'signing_date' => now()->addDay()->toDateString(),
            'activity_title' => $scheduleOk->title,
            'origin_location' => 'Kantor BPS Kabupaten Kolaka Utara',
            'destination_location' => 'Kecamatan Pakue',
            'activity_location' => 'Kecamatan Pakue',
            'destination_purpose' => $okData['purpose_narrative'],
            'work_description' => 'Melakukan pencacahan ruta petani di desa binaan.',
            'action_type' => 'submitted',
        ];

        $postResp = $this->actingAs($officer)->post(route('petugas.reports.store'), $reportData);
        $postResp->assertRedirect(route('petugas.reports.index'));
        $postResp->assertSessionHas('success');

        $createdReport = \App\Models\OfficerReport::where('user_id', $officer->id)->where('schedule_id', $scheduleOk->id)->first();
        $this->assertNotNull($createdReport);
        $this->assertEquals($scheduleOk->id, $createdReport->schedule_id);

        // Submit 2nd report on schedule OK (quota is 1, so this MUST be locked and rejected)
        $postResp2 = $this->actingAs($officer)->post(route('petugas.reports.store'), $reportData);
        $postResp2->assertSessionHas('error');
        $this->assertStringContainsString('telah habis', session('error'));
    }

    public function test_petugas_reports_requires_at_least_one_photo_and_supports_gallery_upload(): void
    {
        $officer = User::where('role', 'petugas')->first();
        $admin = User::where('role', 'admin')->first();

        $assignment = Assignment::create([
            'title' => 'Survei Uji Coba Dokumentasi 2026',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
            'location' => 'Kecamatan Lasusua',
            'status' => 'ongoing',
            'is_enabled_by_admin' => true,
            'created_by' => $admin->id,
        ]);

        // 1. Submit tanpa foto dengan enforce_photo -> HARUS GAGAL
        $failData = [
            'assignment_id' => $assignment->id,
            'activity_title' => 'Pencacahan Tanpa Foto',
            'work_description' => 'Mencoba kirim laporan tanpa melampirkan foto.',
            'action_type' => 'submitted',
            'enforce_photo' => 1,
            'camera_photos' => [],
        ];

        $failResp = $this->actingAs($officer)->post(route('petugas.reports.store'), $failData);
        $failResp->assertSessionHas('error');
        $this->assertStringContainsString('Wajib melampirkan minimal 1 foto dokumentasi', session('error'));

        // 2. Submit dengan foto dari galeri bertimestamp -> HARUS BERHASIL
        // 1x1 valid base64 JPEG
        $dummyBase64Jpeg = 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=';

        $successData = [
            'assignment_id' => $assignment->id,
            'activity_title' => 'Pencacahan dengan Foto Galeri Bertimestamp',
            'work_description' => 'Mendata kemarin, melampirkan foto galeri bertimestamp hari kemarin.',
            'action_type' => 'submitted',
            'enforce_photo' => 1,
            'camera_photos' => [$dummyBase64Jpeg],
            'camera_latitudes' => ['-3.489123'],
            'camera_longitudes' => ['121.234567'],
            'camera_location_names' => ['Kecamatan Lasusua (Galeri Bertimestamp)'],
            'camera_captured_ats' => [now()->subDay()->toISOString()],
        ];

        $successResp = $this->actingAs($officer)->post(route('petugas.reports.store'), $successData);
        $successResp->assertRedirect(route('petugas.reports.index'));
        $successResp->assertSessionHas('success');

        $report = \App\Models\OfficerReport::where('activity_title', 'Pencacahan dengan Foto Galeri Bertimestamp')->first();
        $this->assertNotNull($report);
        $this->assertCount(1, $report->attachments);

        $attachment = $report->attachments->first();
        $this->assertStringContainsString('Dokumentasi Galeri', $attachment->caption);
    }

    public function test_activity_date_and_signing_date_constraints_with_schedule_and_photo_sync(): void
    {
        $officer = User::where('role', 'petugas')->first();
        $admin = User::where('role', 'admin')->first();

        $assignment = Assignment::create([
            'title' => 'Survei Uji Validasi Tanggal 2026',
            'start_date' => '2026-06-01',
            'end_date' => '2026-06-30',
            'location' => 'Kecamatan Pakue',
            'status' => 'ongoing',
            'is_enabled_by_admin' => true,
            'created_by' => $admin->id,
        ]);

        $schedule = Schedule::create([
            'title' => 'Jadwal Pendataan Lapangan Tanggal 6 s.d. 12',
            'assignment_id' => $assignment->id,
            'start_time' => '2026-06-06 08:00:00',
            'end_time' => '2026-06-12 17:00:00',
            'status' => 'scheduled',
            'perjadin_unit' => 'OK',
            'perjadin_quota' => 5,
            'location' => 'Kecamatan Pakue',
            'origin_location' => 'Kantor BPS Kabupaten Kolaka Utara',
            'destination_location' => 'Kecamatan Pakue',
            'created_by' => $admin->id,
        ]);

        $dummyBase64Jpeg = 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=';

        // 1. Submit dengan Tanggal Perjadin sebelum jadwal (2026-06-05 < 2026-06-06) -> HARUS GAGAL
        $failBeforeResp = $this->actingAs($officer)->post(route('petugas.reports.store'), [
            'assignment_id' => $assignment->id,
            'schedule_id' => $schedule->id,
            'activity_title' => 'Perjadin Sebelum Rentang',
            'activity_date' => '2026-06-05',
            'signing_date' => '2026-06-05',
            'work_description' => 'Mencoba kirim laporan dengan tanggal sebelum jadwal.',
            'action_type' => 'submitted',
            'enforce_photo' => 1,
            'camera_photos' => [$dummyBase64Jpeg],
        ]);
        $failBeforeResp->assertSessionHas('error');
        $this->assertStringContainsString('tidak boleh sebelum tanggal awal jadwal', session('error'));

        // 2. Submit dengan Tanggal Perjadin setelah jadwal (2026-06-13 > 2026-06-12) -> HARUS GAGAL
        $failAfterResp = $this->actingAs($officer)->post(route('petugas.reports.store'), [
            'assignment_id' => $assignment->id,
            'schedule_id' => $schedule->id,
            'activity_title' => 'Perjadin Setelah Rentang',
            'activity_date' => '2026-06-13',
            'signing_date' => '2026-06-13',
            'work_description' => 'Mencoba kirim laporan dengan tanggal setelah jadwal.',
            'action_type' => 'submitted',
            'enforce_photo' => 1,
            'camera_photos' => [$dummyBase64Jpeg],
        ]);
        $failAfterResp->assertSessionHas('error');
        $this->assertStringContainsString('tidak boleh melewati batas akhir jadwal', session('error'));

        // 3. Submit dengan Tanggal Penandatanganan lebih awal dari Tanggal Perjadin (signing: 07 < activity: 08) -> HARUS GAGAL
        $failSignResp = $this->actingAs($officer)->post(route('petugas.reports.store'), [
            'assignment_id' => $assignment->id,
            'schedule_id' => $schedule->id,
            'activity_title' => 'TTD Lebih Awal dari Perjadin',
            'activity_date' => '2026-06-08',
            'signing_date' => '2026-06-07',
            'work_description' => 'Mencoba kirim laporan dengan tanggal TTD mendahului tanggal perjadin.',
            'action_type' => 'submitted',
            'enforce_photo' => 1,
            'camera_photos' => [$dummyBase64Jpeg],
        ]);
        $failSignResp->assertSessionHas('error');
        $this->assertStringContainsString('minimal harus sama atau setelah Tanggal Perjalanan Dinas', session('error'));

        // 4. Submit dengan Tanggal Valid: Perjadin dalam Jadwal (08) & TTD setelahnya (09) -> HARUS SUKSES
        $successResp = $this->actingAs($officer)->post(route('petugas.reports.store'), [
            'assignment_id' => $assignment->id,
            'schedule_id' => $schedule->id,
            'activity_title' => 'Laporan Perjadin Sah dan Terverifikasi',
            'activity_date' => '2026-06-08',
            'signing_date' => '2026-06-09',
            'work_description' => 'Pendataan di lapangan sesuai jadwal dan TTD dilakukan keesokan harinya.',
            'action_type' => 'submitted',
            'enforce_photo' => 1,
            'camera_photos' => [$dummyBase64Jpeg],
            'camera_captured_ats' => ['2026-11-29T10:15:30.000Z'], // jam bebas, tanggal harus dikunci ke activity_date
        ]);
        $successResp->assertRedirect(route('petugas.reports.index'));
        $successResp->assertSessionHas('success');

        $report = \App\Models\OfficerReport::where('activity_title', 'Laporan Perjadin Sah dan Terverifikasi')->first();
        $this->assertNotNull($report);
        $this->assertEquals('2026-06-08', $report->activity_date->toDateString());
        $this->assertEquals('2026-06-09', $report->signing_date->toDateString());

        // 5. Periksa penguncian tanggal Foto Dokumentasi: Tanggal foto HARUS SAMA PERSIS dengan Tanggal Perjadin (2026-06-08)
        $this->assertCount(1, $report->attachments);
        $att = $report->attachments->first();
        $this->assertEquals('2026-06-08', $att->captured_at->toDateString());
    }

    public function test_admin_can_add_officers_to_schedule_by_ppl_and_pml_group(): void
    {
        $admin = User::where('role', 'admin')->first();

        $assignment = Assignment::create([
            'title' => 'Survei Uji Kelompok Petugas PPL PML',
            'start_date' => '2026-07-01',
            'end_date' => '2026-07-15',
            'location' => 'Kecamatan Lasusua',
            'status' => 'ongoing',
            'is_enabled_by_admin' => true,
            'created_by' => $admin->id,
        ]);

        $schedule = Schedule::create([
            'title' => 'Agenda Survei Khusus PPL',
            'assignment_id' => $assignment->id,
            'start_time' => '2026-07-02 08:00:00',
            'end_time' => '2026-07-05 17:00:00',
            'status' => 'scheduled',
            'location' => 'Kecamatan Lasusua',
            'created_by' => $admin->id,
        ]);

        // 1. Tarik Cepat all_ppl ketika assignment belum memiliki petugas (auto fallback ke master petugas)
        $respPpl = $this->actingAs($admin)->post(route('admin.schedules.officers.store', $schedule), [
            'officer_mode' => 'group',
            'officer_group' => 'all_ppl',
            'sample_quota' => 10,
            'sample_unit' => 'Rumah Tangga',
            'perjadin_quota' => 1,
            'perjadin_unit' => 'OK',
        ]);

        $respPpl->assertRedirect();
        $respPpl->assertSessionHas('success');

        // Pastikan petugas PPL berhasil dimasukkan ke schedule
        $scheduleOfficers = \App\Models\ScheduleOfficer::where('schedule_id', $schedule->id)->get();
        $this->assertGreaterThan(0, $scheduleOfficers->count());
        $this->assertTrue($scheduleOfficers->every(fn($so) => $so->activity_role === 'PPL'));

        // Cek halaman detail jadwal menonaktifkan opsi all_ppl karena seluruh PPL sudah masuk jadwal
        $showRes = $this->actingAs($admin)->get(route('admin.schedules.show', $schedule));
        $showRes->assertOk();
        $showRes->assertSee('Sudah Terpilih Semua');

        // 2. Tarik Cepat all_pml
        $respPml = $this->actingAs($admin)->post(route('admin.schedules.officers.store', $schedule), [
            'officer_mode' => 'group',
            'officer_group' => 'all_pml',
            'sample_quota' => 0,
            'sample_unit' => 'Rumah Tangga',
            'perjadin_quota' => 1,
            'perjadin_unit' => 'OK',
        ]);

        $respPml->assertRedirect();
        $respPml->assertSessionHas('success');

        $pmlOfficers = \App\Models\ScheduleOfficer::where('schedule_id', $schedule->id)->where('activity_role', 'PML')->get();
        $this->assertGreaterThan(0, $pmlOfficers->count());
    }

    public function test_admin_can_update_schedule_header_and_sync_quota_to_all_officers(): void
    {
        $admin = User::where('role', 'admin')->first();
        $officer = User::where('role', 'petugas')->first();

        $schedule = Schedule::create([
            'title' => 'Uji Sinkronisasi Kuota Header',
            'start_time' => '2026-08-01 08:00:00',
            'end_time' => '2026-08-05 17:00:00',
            'status' => 'scheduled',
            'location' => 'Kecamatan Lasusua',
            'sample_quota' => 0,
            'perjadin_quota' => 1,
            'created_by' => $admin->id,
        ]);

        \App\Models\ScheduleOfficer::create([
            'schedule_id' => $schedule->id,
            'user_id' => $officer->id,
            'activity_role' => 'PPL',
            'sample_quota' => 0,
            'sample_unit' => 'Rumah Tangga',
            'perjadin_quota' => 1,
            'perjadin_unit' => 'OK',
            'is_active' => true,
        ]);

        // Update header dengan sync_to_officers = 1 dan sample_quota = 15
        $response = $this->actingAs($admin)->put(route('admin.schedules.update', $schedule), [
            'title' => 'Uji Sinkronisasi Kuota Header Diperbarui',
            'start_time' => '2026-08-01 08:00:00',
            'end_time' => '2026-08-05 17:00:00',
            'status' => 'scheduled',
            'location' => 'Kecamatan Lasusua',
            'sample_quota' => 15,
            'sample_unit' => 'Rumah Tangga',
            'perjadin_quota' => 0,
            'perjadin_unit' => 'OK',
            'sync_to_officers' => '1',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertStringContainsString('berhasil disinkronkan', session('success'));

        $so = \App\Models\ScheduleOfficer::where('schedule_id', $schedule->id)->where('user_id', $officer->id)->first();
        $this->assertEquals(15, $so->sample_quota);
        $this->assertEquals(0, $so->perjadin_quota);
    }

    public function test_admin_can_create_schedule_selecting_officer_group_without_individual_officer(): void
    {
        $admin = User::where('role', 'admin')->first();
        $pplUser = User::where('role', 'petugas')->first();
        $pmlUser = User::where('role', 'pegawai')->first();

        $assignment = Assignment::create([
            'title' => 'Kegiatan Uji Penempatan Kelompok',
            'start_date' => '2026-09-01',
            'end_date' => '2026-09-10',
            'location' => 'Kolaka Utara',
            'status' => 'ongoing',
            'created_by' => $admin->id,
        ]);

        AssignmentOfficer::create([
            'assignment_id' => $assignment->id,
            'user_id' => $pplUser->id,
            'member_type' => 'Mitra',
            'activity_role' => 'PPL',
            'activity_roles' => ['PPL'],
            'is_active' => true,
            'status' => 'pending',
        ]);

        AssignmentOfficer::create([
            'assignment_id' => $assignment->id,
            'user_id' => $pmlUser->id,
            'member_type' => 'Organik',
            'activity_role' => 'PML',
            'activity_roles' => ['PML'],
            'is_active' => true,
            'status' => 'pending',
        ]);

        // Create schedule with officer_group = 'all_ppl' and no officer_id
        $response = $this->actingAs($admin)->post(route('admin.schedules.store'), [
            'title' => 'Agenda Khusus PPL via Penempatan',
            'assignment_id' => $assignment->id,
            'officer_group' => 'all_ppl',
            'start_time' => '2026-09-02 08:30:00',
            'end_time' => '2026-09-02 12:30:00',
            'origin_location' => 'Kantor BPS',
            'destination_location' => 'Lasusua',
            'status' => 'scheduled',
        ]);

        $response->assertRedirect(route('admin.schedules.index'));
        $schedule = Schedule::where('title', 'Agenda Khusus PPL via Penempatan')->firstOrFail();

        $assignedUserIds = \App\Models\ScheduleOfficer::where('schedule_id', $schedule->id)->pluck('user_id')->toArray();
        $this->assertContains($pplUser->id, $assignedUserIds);
        $this->assertNotContains($pmlUser->id, $assignedUserIds);
    }

    public function test_admin_can_assign_multiple_officers_via_detail_modal(): void
    {
        $admin = User::where('role', 'admin')->first();
        $mitraOfficer = User::where('role', 'petugas')->first();
        $organikOfficer = User::where('role', 'pegawai')->first();

        $assignment = Assignment::create([
            'title' => 'Kegiatan Uji Multi Assign Detail',
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-15',
            'location' => 'Lasusua',
            'status' => 'ongoing',
            'created_by' => $admin->id,
        ]);

        // Pastikan halaman detail menampilkan filter PPL/PCL, PML, Organik, Mitra di modal
        $showResponse = $this->actingAs($admin)->get(route('admin.assignments.show', $assignment));
        $showResponse->assertOk();
        $showResponse->assertSee('PCL / PPL');
        $showResponse->assertSee('Organik');
        $showResponse->assertSee('Mitra');

        // Assign 2 petugas sekaligus (user_ids array)
        $response = $this->actingAs($admin)->post(route('admin.assignments.officers.assign', $assignment), [
            'user_ids' => [$mitraOfficer->id, $organikOfficer->id],
            'activity_roles' => ['PPL'],
            'specific_task' => 'Pencacahan dan Pendampingan',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('assignment_officers', [
            'assignment_id' => $assignment->id,
            'user_id' => $mitraOfficer->id,
            'member_type' => 'Mitra',
            'activity_role' => 'PPL',
        ]);

        $this->assertDatabaseHas('assignment_officers', [
            'assignment_id' => $assignment->id,
            'user_id' => $organikOfficer->id,
            'member_type' => 'Organik',
            'activity_role' => 'PPL',
        ]);
    }

    public function test_admin_can_download_assignment_template_xlsx_and_csv(): void
    {
        $admin = User::where('role', 'admin')->first();

        // 1. Download CSV
        $csvResponse = $this->actingAs($admin)->get(route('admin.assignments.template.download', ['format' => 'csv']));
        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString('NO', $csvContent);
        $this->assertStringContainsString('Nama Petugas', $csvContent);
        $this->assertStringContainsString('NIK/NIP', $csvContent);
        $this->assertStringContainsString('Role', $csvContent);
        $this->assertStringContainsString('Wilayah Tugas', $csvContent);
        $this->assertStringContainsString('Nama Kegiatan', $csvContent);
        $this->assertStringNotContainsString('Wilayah Asal', $csvContent);
        $this->assertStringNotContainsString('Nama Sampel', $csvContent);
        $this->assertStringContainsString('Abd. Muis', $csvContent);
        $this->assertStringContainsString('Asma Rahmani Nurfaidah, S.Tr.Stat.', $csvContent);
        $this->assertStringContainsString('Narendra', $csvContent);

        // 2. Download XLSX
        $xlsxResponse = $this->actingAs($admin)->get(route('admin.assignments.template.download', ['format' => 'xlsx']));
        $xlsxResponse->assertOk();
        $xlsxContent = $xlsxResponse->streamedContent();
        $this->assertNotEmpty($xlsxContent);

        // Verify valid zip archive and parsed values
        $tmpFile = tempnam(sys_get_temp_dir(), 'test_tpl_') . '.xlsx';
        file_put_contents($tmpFile, $xlsxContent);

        $parser = app(\App\Services\SimpleExcelParser::class);
        $parsed = $parser->parse($tmpFile);
        @unlink($tmpFile);

        $this->assertNotEmpty($parsed);
        $first = $parsed[0];
        $this->assertEquals('Abd. Muis', $first['nama_petugas']);
        $this->assertEquals('PPL', $first['role']);
        $this->assertEquals('Wawo', $first['wilayah_tugas']);
        $this->assertEquals('Pendataan Lapangan Profil Responden Pertanian 2026', $first['nama_kegiatan']);
        $this->assertEquals('', $first['wilayah_asal']);
    }

    public function test_process_parsed_rows_populates_status_role_and_locations(): void
    {
        $admin = User::where('role', 'admin')->first();
        $controller = app(\App\Http\Controllers\Admin\AssignmentController::class);

        $assignment = Assignment::create([
            'title' => 'Kegiatan Survei Uji Impor Lengkap',
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-10',
            'location' => 'Kabupaten Kolaka Utara',
            'status' => 'ongoing',
            'created_by' => $admin->id,
        ]);

        $sampleData = [
            [
                'nama_petugas' => 'Petugas Baru Lapangan',
                'status' => 'Mitra',
                'role' => 'PPL',
                'wilayah_asal' => 'Pakue',
                'wilayah_tugas' => 'Tolala',
                'nama_kegiatan' => 'Kegiatan Survei Uji Impor Lengkap',
                'pembebanan_anggaran' => 'DIPA BPS',
                'nama_sampel' => 'KRT Bapak Rudi',
                'id_sobat' => '740899001',
                'jenis_kelamin' => 'Laki-Laki',
            ],
            [
                'nama_petugas' => 'Pegawai Organik Pengawas',
                'status' => 'Organik',
                'role' => 'Pengawas Kab.',
                'wilayah_asal' => 'BPS Kolaka Utara',
                'wilayah_tugas' => 'Tolala',
                'nama_kegiatan' => 'Kegiatan Survei Uji Impor Lengkap',
                'pembebanan_anggaran' => 'DIPA BPS',
                'nama_sampel' => '',
                'id_sobat' => '740899002',
                'jenis_kelamin' => 'Perempuan',
            ],
        ];

        $counts = $controller->processParsedRowsForAssignment($assignment, $sampleData);

        $this->assertEquals(2, $counts['officers']);
        $this->assertEquals(1, $counts['respondents']);

        // Check Mitra Officer
        $mitraOfficer = User::where('name', 'Petugas Baru Lapangan')->firstOrFail();
        $mitraLink = AssignmentOfficer::where('assignment_id', $assignment->id)->where('user_id', $mitraOfficer->id)->firstOrFail();
        $this->assertEquals('Mitra', $mitraLink->member_type);
        $this->assertEquals('PPL', $mitraLink->activity_role);
        $this->assertEquals('Pakue', $mitraLink->origin_location);
        $this->assertEquals('Tolala', $mitraLink->destination_location);

        // Check Organik Officer
        $organikOfficer = User::where('name', 'Pegawai Organik Pengawas')->firstOrFail();
        $organikLink = AssignmentOfficer::where('assignment_id', $assignment->id)->where('user_id', $organikOfficer->id)->firstOrFail();
        $this->assertEquals('Organik', $organikLink->member_type);
        $this->assertEquals('Pengawas Kabupaten', $organikLink->activity_role);
        $this->assertEquals('Pengawas Kab.', $organikLink->roles_summary);
        $this->assertEquals('BPS Kolaka Utara', $organikLink->origin_location);
        $this->assertEquals('Tolala', $organikLink->destination_location);
    }

    public function test_manual_assignment_generates_wilayah_asal_from_user_management(): void
    {
        $admin = User::where('role', 'admin')->first();
        $mitraPakue = User::factory()->create([
            'name' => 'Mitra Asal Pakue',
            'username' => 'mitra_asal_pakue',
            'role' => 'petugas',
            'district' => 'Pakue Utara',
            'status' => 'active',
        ]);
        $organikBps = User::factory()->create([
            'name' => 'Pegawai Asal BPS',
            'username' => 'pegawai_asal_bps',
            'role' => 'pegawai',
            'district' => 'BPS Kolaka Utara',
            'status' => 'active',
        ]);

        // 1. Create assignment manually with selected officers
        $storeRes = $this->actingAs($admin)->post(route('admin.assignments.store'), [
            'title' => 'Survei Uji Wilayah Asal Otomatis',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-10',
            'status' => 'ongoing',
            'officer_ids' => [$mitraPakue->id],
        ]);
        $assignment = Assignment::where('title', 'Survei Uji Wilayah Asal Otomatis')->firstOrFail();
        $storeRes->assertRedirect(route('admin.assignments.show', $assignment));

        $this->assertDatabaseHas('assignment_officers', [
            'assignment_id' => $assignment->id,
            'user_id' => $mitraPakue->id,
            'origin_location' => 'Pakue Utara',
            'destination_location' => null,
            'activity_role' => null,
        ]);

        // Detail page should display 'Pilih Role' and 'Isi Wilayah Tugas' prompts for manual checkbox entry
        $showRes = $this->actingAs($admin)->get(route('admin.assignments.show', $assignment));
        $showRes->assertOk();
        $showRes->assertSee('Pakue Utara');
        $showRes->assertSee('Pilih Role');
        $showRes->assertSee('Isi Wilayah Tugas');

        // 2. Assign additional officer via Detail page (multi/manual without typing origin or destination)
        $assignRes = $this->actingAs($admin)->post(route('admin.assignments.officers.assign', $assignment), [
            'user_ids' => [$organikBps->id],
            'activity_roles' => ['PML'],
        ]);
        $assignRes->assertRedirect();

        $this->assertDatabaseHas('assignment_officers', [
            'assignment_id' => $assignment->id,
            'user_id' => $organikBps->id,
            'origin_location' => 'BPS Kolaka Utara',
            'destination_location' => null,
        ]);

        // 3. Process Excel row where Role and Wilayah Tugas are empty
        $controller = app(\App\Http\Controllers\Admin\AssignmentController::class);
        $excelUser = User::factory()->create([
            'name' => 'Petugas Excel Kosong',
            'username' => 'petugas_excel_kosong',
            'role' => 'petugas',
            'district' => 'Lasusua',
            'status' => 'active',
        ]);
        $controller->processParsedRowsForAssignment($assignment, [
            [
                'nama_petugas' => 'Petugas Excel Kosong',
                'status' => 'Mitra',
                'role' => '',
                'penugasan' => '',
                'wilayah_asal' => '',
                'wilayah_tugas' => '',
                'nama_kegiatan' => $assignment->title,
                'pembebanan_anggaran' => '',
                'nama_sampel' => '',
                'id_sobat' => '',
                'jenis_kelamin' => '',
            ],
        ]);
        $this->assertDatabaseHas('assignment_officers', [
            'assignment_id' => $assignment->id,
            'user_id' => $excelUser->id,
            'origin_location' => 'Lasusua',
            'destination_location' => null,
            'activity_role' => null,
        ]);
    }

    public function test_admin_and_petugas_five_post_tita_revisions_work_end_to_end(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Perjadin',
            'username' => 'admin_perjadin',
            'role' => 'admin',
            'status' => 'active',
        ]);

        $petugas = User::factory()->create([
            'name' => 'Petugas Perjadin Ganda',
            'username' => 'petugas_perjadin_ganda',
            'role' => 'petugas',
            'district' => 'Lasusua',
            'status' => 'active',
        ]);

        $assignment = Assignment::create([
            'title' => 'Survei Revisi Perjadin Terintegrasi',
            'status' => 'ongoing',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-20',
            'location' => 'Kabupaten Kolaka Utara',
            'created_by' => $admin->id,
        ]);

        $storeScheduleRes = $this->actingAs($admin)->post(route('admin.schedules.store'), [
            'title' => 'Pendataan Lapangan Revisi',
            'assignment_id' => $assignment->id,
            'officer_ids' => [$petugas->id],
            'start_time' => '2026-12-10 08:00:00',
            'end_time' => '2026-12-15 17:00:00',
            'origin_location' => 'Kantor BPS Kolaka Utara',
            'destination_location' => 'Kecamatan Lasusua',
            'status' => 'scheduled',
            'perjadin_quota' => 1,
            'perjadin_unit' => 'OK',
        ]);
        $storeScheduleRes->assertRedirect(route('admin.schedules.index'));

        /** @var Schedule $schedule */
        $schedule = Schedule::where('title', 'Pendataan Lapangan Revisi')->firstOrFail();
        $this->assertSame(170000, $schedule->transport_cost);
        $this->assertNull($schedule->daily_allowance);

        /** @var ScheduleOfficer $officerRow */
        $officerRow = ScheduleOfficer::where('schedule_id', $schedule->id)
            ->where('user_id', $petugas->id)
            ->firstOrFail();

        // Revision 1, 2, 3, 5: OP defaults (170.000 & 150.000), then custom OP edit, destination, execution_date, and SK basis
        $this->actingAs($admin)->put(route('admin.schedules.officers.update', [$schedule, $officerRow]), [
            'sample_quota' => 5,
            'sample_unit' => 'Rumah Tangga',
            'perjadin_quota' => 1,
            'perjadin_unit' => 'OP',
        ])->assertRedirect();

        $officerRow->refresh();
        $this->assertSame(170000, $officerRow->transport_cost);
        $this->assertSame(150000, $officerRow->daily_allowance);

        // Switch to 0 quota without SK fields (allowed when perjadin_quota == 0)
        $this->actingAs($admin)->put(route('admin.schedules.officers.update', [$schedule, $officerRow]), [
            'sample_quota' => 0,
            'sample_unit' => 'Rumah Tangga',
            'perjadin_quota' => 0,
            'perjadin_unit' => 'OK',
            'transport_cost' => '',
        ])->assertRedirect();

        $officerRow->refresh();
        $this->assertSame(0, $officerRow->perjadin_quota);
        $this->assertSame(170000, $officerRow->transport_cost);
        $this->assertNull($officerRow->daily_allowance);

        // Full update with OP custom costs, execution_date, destination_location, SK number/date/subject/link
        $this->actingAs($admin)->put(route('admin.schedules.officers.update', [$schedule, $officerRow]), [
            'execution_date' => '2026-12-12',
            'sample_quota' => 10,
            'sample_unit' => 'Rumah Tangga',
            'perjadin_quota' => 1,
            'perjadin_unit' => 'OP',
            'transport_cost' => 'Rp. 185.000',
            'daily_allowance' => 'Rp. 160.000',
            'destination_location' => 'Kecamatan Batu Putih',
            'sk_number' => 'SK-74080/01/2026',
            'sk_date' => '2026-12-01',
            'sk_subject' => 'Penugasan Survei Lapangan Khusus',
            'sk_document_link' => 'https://drive.google.com/file/d/sk-perjadin-test',
        ])->assertRedirect();

        $officerRow->refresh();
        $this->assertSame('2026-12-12', $officerRow->execution_date?->format('Y-m-d'));
        $this->assertSame('Kecamatan Batu Putih', $officerRow->destination_location);
        $this->assertSame(185000, $officerRow->transport_cost);
        $this->assertSame(160000, $officerRow->daily_allowance);
        $this->assertSame('SK-74080/01/2026', $officerRow->sk_number);
        $this->assertSame('Penugasan Survei Lapangan Khusus', $officerRow->sk_subject);
        $this->assertSame('https://drive.google.com/file/d/sk-perjadin-test', $officerRow->sk_document_link);

        $detailRes = $this->actingAs($admin)->get(route('admin.schedules.show', $schedule));
        $detailRes->assertOk();
        $detailRes->assertSee('Kecamatan Batu Putih');
        $detailRes->assertSee('185.000');
        $detailRes->assertSee('160.000');
        $detailRes->assertSee('SK-74080/01/2026');

        // Revision 4: Duplicate officer row on Detail Jadwal -> 2 rows stored in DB -> Petugas quota 0/2
        $dupOfficerRes = $this->actingAs($admin)->post(route('admin.schedules.officers.duplicate', [$schedule, $officerRow]));
        $dupOfficerRes->assertRedirect();

        $this->assertSame(2, ScheduleOfficer::where('schedule_id', $schedule->id)->where('user_id', $petugas->id)->count());

        $schedule->load(['scheduleOfficers', 'reports']);
        $infoInitial = $schedule->getOfficerPerjadinInfo($petugas->id);
        $this->assertSame(2, $infoInitial['quota']);
        $this->assertSame(0, $infoInitial['used']);
        $this->assertSame(2, $infoInitial['remaining']);
        $this->assertFalse($infoInitial['is_locked']);

        $petugasSchedRes = $this->actingAs($petugas)->get(route('petugas.schedules.index'));
        $petugasSchedRes->assertOk();
        $petugasSchedRes->assertSee('Kuota: 0/2 OP');
        $petugasSchedRes->assertSee('Kecamatan Batu Putih');
        $petugasSchedRes->assertSee('SK-74080/01/2026');
        $petugasSchedRes->assertSee('Buka Dokumen SK');

        $petugasReportIndexRes = $this->actingAs($petugas)->get(route('petugas.reports.index'));
        $petugasReportIndexRes->assertOk();
        $petugasReportIndexRes->assertSee('Kuota: 0/2');

        // Submit Report #1 and Report #2 up to 2/2, then #3 must be blocked
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $submitRes = $this->actingAs($petugas)->post(route('petugas.reports.store'), [
                'assignment_id' => $assignment->id,
                'schedule_id' => $schedule->id,
                'activity_title' => "Pendataan Lapangan Revisi #{$attempt}",
                'activity_date' => '2026-12-12',
                'signing_date' => '2026-12-12',
                'signing_city' => 'Lasusua',
                'work_description' => "Laporan ke-{$attempt} berjalan lancar.",
                'action_type' => 'submitted',
                'skip_photo_for_testing' => 1,
            ]);
            $submitRes->assertRedirect();
        }

        $firstReport = \App\Models\OfficerReport::where('schedule_id', $schedule->id)->where('user_id', $petugas->id)->firstOrFail();
        $this->assertSame('Kecamatan Batu Putih', $firstReport->destination_location);
        $resolvedExpenses = $firstReport->resolved_expense_items;
        $this->assertCount(2, $resolvedExpenses);
        $this->assertSame(185000, $resolvedExpenses[0]['amount']);
        $this->assertSame(160000, $resolvedExpenses[1]['amount']);

        $blockedRes = $this->actingAs($petugas)->post(route('petugas.reports.store'), [
            'assignment_id' => $assignment->id,
            'schedule_id' => $schedule->id,
            'activity_title' => 'Pendataan Lapangan Revisi #3',
            'activity_date' => '2026-12-12',
            'signing_date' => '2026-12-12',
            'signing_city' => 'Lasusua',
            'work_description' => 'Seharusnya ditolak karena kuota 2/2 habis.',
            'action_type' => 'submitted',
            'skip_photo_for_testing' => 1,
        ]);
        $blockedRes->assertSessionHas('error');
        $this->assertSame(2, \App\Models\OfficerReport::where('schedule_id', $schedule->id)->where('user_id', $petugas->id)->count());

        // Admin duplicates the schedule from Menu Jadwal Kegiatan
        $dupSchedRes = $this->actingAs($admin)->post(route('admin.schedules.duplicate', $schedule));
        $dupSchedRes->assertRedirect();

        $duplicatedSchedule = Schedule::where('title', 'Pendataan Lapangan Revisi (Duplikat)')->firstOrFail();
        $this->assertSame(2, $duplicatedSchedule->scheduleOfficers()->where('user_id', $petugas->id)->count());
    }

    public function test_assign_officer_modal_has_no_role_preselected_by_default(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Role Default',
            'username' => 'admin_role_default',
            'role' => 'admin',
            'status' => 'active',
        ]);

        $assignment = Assignment::create([
            'title' => 'Survei Tanpa Default Role',
            'status' => 'ongoing',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-10',
            'location' => 'Kabupaten Kolaka Utara',
            'basis_dipa' => 'DIPA BPS Kabupaten Kolaka Utara',
            'basis_st' => 'SK Kepala BPS Kolaka Utara Nomor B-1812/74080/HM.300/2026',
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.assignments.show', $assignment));
        $response->assertOk();
        $response->assertSee('2. Surat Keputusan:');
        $response->assertDontSee('2. Surat Tugas:');

        $html = $response->getContent();
        preg_match_all('/<input[^>]*class="[^"]*assign-role-checkbox[^"]*"[^>]*>/i', $html, $matches);
        $this->assertNotEmpty($matches[0]);
        foreach ($matches[0] as $inputTag) {
            $this->assertDoesNotMatchRegularExpression('/\bchecked\b/i', $inputTag);
        }
    }

    public function test_admin_can_export_schedule_officers_to_excel(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Export Jadwal',
            'username' => 'admin_export_jadwal',
            'role' => 'admin',
            'status' => 'active',
        ]);

        $mitra = User::factory()->create([
            'name' => 'Abd. Muis Export',
            'username' => 'abd_muis_export',
            'nik' => '740822020032',
            'role' => 'petugas',
            'district' => 'Lasusua',
            'status' => 'active',
        ]);

        $organik = User::factory()->create([
            'name' => 'Tri Organik Export',
            'username' => 'tri_organik_export',
            'nik' => '199002122019031001',
            'role' => 'pegawai',
            'district' => 'BPS Kolaka Utara',
            'status' => 'active',
        ]);

        $assignment = Assignment::create([
            'title' => 'Sensua Ekonomi Export Test',
            'status' => 'ongoing',
            'start_date' => '2026-11-16',
            'end_date' => '2026-11-30',
            'location' => 'Lasusua',
            'created_by' => $admin->id,
        ]);

        $schedule = Schedule::create([
            'title' => 'Pelatihan Export',
            'assignment_id' => $assignment->id,
            'start_time' => '2026-11-17 08:30:00',
            'end_time' => '2026-11-17 11:30:00',
            'location' => 'Kantor BPS Kolaka Utara → Kantor BPS kolut',
            'origin_location' => 'Kantor BPS Kolaka Utara',
            'destination_location' => 'Kantor BPS kolut',
            'status' => 'scheduled',
            'sample_quota' => 5,
            'sample_unit' => 'Rumah Tangga',
            'perjadin_quota' => 1,
            'perjadin_unit' => 'OP',
            'transport_cost' => 170000,
            'daily_allowance' => 150000,
        ]);

        ScheduleOfficer::create([
            'schedule_id' => $schedule->id,
            'user_id' => $mitra->id,
            'member_type' => 'mitra',
            'activity_role' => 'PPL',
            'execution_date' => '2026-11-18',
            'sample_quota' => 10,
            'sample_unit' => 'Rumah Tangga',
            'perjadin_quota' => 1,
            'perjadin_unit' => 'OP',
            'transport_cost' => 170000,
            'daily_allowance' => 150000,
            'destination_location' => 'Lasusua',
            'sk_number' => 'SK-01/74080/2026',
            'sk_date' => '2026-11-10',
            'sk_subject' => 'Penugasan Pelatihan Export',
            'sk_document_link' => 'https://drive.google.com/file/d/export-test',
            'is_active' => true,
        ]);

        ScheduleOfficer::create([
            'schedule_id' => $schedule->id,
            'user_id' => $organik->id,
            'member_type' => 'organik',
            'activity_role' => 'PML',
            'sample_quota' => 0,
            'sample_unit' => 'Rumah Tangga',
            'perjadin_quota' => 0,
            'perjadin_unit' => 'OK',
            'transport_cost' => 170000,
            'daily_allowance' => null,
            'destination_location' => 'Kantor BPS kolut',
            'is_active' => true,
        ]);

        // Show page renders Download Excel button for admin
        $showRes = $this->actingAs($admin)->get(route('admin.schedules.show', $schedule));
        $showRes->assertOk();
        $showRes->assertSee('Download Excel');
        $showRes->assertSee(route('admin.schedules.officers.export', $schedule));

        // Petugas cannot access admin officer export route
        $this->actingAs($mitra)
            ->get(route('admin.schedules.officers.export', $schedule))
            ->assertRedirect(route('petugas.dashboard'));

        // Admin exports valid XLSX containing all allocated officer rows
        $exportRes = $this->actingAs($admin)->get(route('admin.schedules.officers.export', $schedule));
        $exportRes->assertOk();
        $exportRes->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('Daftar_Petugas_pelatihan_export.xlsx', (string) $exportRes->headers->get('Content-Disposition'));

        $tmpPath = tempnam(sys_get_temp_dir(), 'test_exp_officers_') . '.xlsx';
        file_put_contents($tmpPath, $exportRes->streamedContent());

        try {
            $rawRows = app(\App\Services\SimpleExcelParser::class)->getRawXlsxRows($tmpPath);
            $this->assertCount(3, $rawRows); // 1 header + 2 officer rows
            $this->assertSame('Nama Petugas', $rawRows[0]['B'] ?? null);
            $this->assertSame('Lokasi Tujuan Perjalanan', $rawRows[0]['N'] ?? null);
            $this->assertSame('Link Dokumen SK', $rawRows[0]['R'] ?? null);

            $this->assertSame('Abd. Muis Export', $rawRows[1]['B'] ?? null);
            $this->assertSame('740822020032', $rawRows[1]['C'] ?? null);
            $this->assertSame('Mitra', $rawRows[1]['D'] ?? null);
            $this->assertSame('PPL', $rawRows[1]['E'] ?? null);
            $this->assertSame('2026-11-18', $rawRows[1]['G'] ?? null);
            $this->assertSame('10', $rawRows[1]['H'] ?? null);
            $this->assertSame('OP', $rawRows[1]['K'] ?? null);
            $this->assertSame('170000', $rawRows[1]['L'] ?? null);
            $this->assertSame('150000', $rawRows[1]['M'] ?? null);
            $this->assertSame('Lasusua', $rawRows[1]['N'] ?? null);
            $this->assertSame('SK-01/74080/2026', $rawRows[1]['O'] ?? null);
            $this->assertSame('https://drive.google.com/file/d/export-test', $rawRows[1]['R'] ?? null);

            $this->assertSame('Tri Organik Export', $rawRows[2]['B'] ?? null);
            $this->assertSame('Organik', $rawRows[2]['D'] ?? null);
            $this->assertSame('PML', $rawRows[2]['E'] ?? null);
            $this->assertSame('OK', $rawRows[2]['K'] ?? null);
            $this->assertSame('170000', $rawRows[2]['L'] ?? null);
            $this->assertSame('-', $rawRows[2]['M'] ?? null);
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_admin_schedules_index_defaults_to_latest_created_and_supports_sort_filter(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Sort Agenda',
            'username' => 'admin_sort_agenda',
            'role' => 'admin',
            'status' => 'active',
        ]);

        $earlier = Schedule::create([
            'title' => 'Agenda Lama Start Desember',
            'start_time' => '2026-12-20 08:00:00',
            'end_time' => '2026-12-20 12:00:00',
            'location' => 'Lasusua',
            'status' => 'scheduled',
        ]);
        Schedule::where('id', $earlier->id)->update(['created_at' => now()->subDays(2)]);

        $newest = Schedule::create([
            'title' => 'Agenda Baru Start November',
            'start_time' => '2026-11-05 08:00:00',
            'end_time' => '2026-11-05 12:00:00',
            'location' => 'Lasusua',
            'status' => 'scheduled',
        ]);
        Schedule::where('id', $newest->id)->update(['created_at' => now()]);

        // Default index should put last-created agenda first
        $defaultRes = $this->actingAs($admin)->get(route('admin.schedules.index'));
        $defaultRes->assertOk();
        $defaultRes->assertSeeInOrder(['Agenda Baru Start November', 'Agenda Lama Start Desember']);

        // Selecting sort=oldest_created reverses order
        $oldestRes = $this->actingAs($admin)->get(route('admin.schedules.index', ['sort' => 'oldest_created']));
        $oldestRes->assertOk();
        $oldestRes->assertSeeInOrder(['Agenda Lama Start Desember', 'Agenda Baru Start November']);

        // Selecting sort=start_desc orders by start_time descending
        $startDescRes = $this->actingAs($admin)->get(route('admin.schedules.index', ['sort' => 'start_desc']));
        $startDescRes->assertOk();
        $startDescRes->assertSeeInOrder(['Agenda Lama Start Desember', 'Agenda Baru Start November']);
    }

    public function test_perjadin_quota_is_restricted_to_zero_and_one(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Batas Perjadin',
            'username' => 'admin_batas_perjadin',
            'role' => 'admin',
            'status' => 'active',
        ]);

        $officer = User::factory()->create([
            'name' => 'Petugas Batas Perjadin',
            'username' => 'petugas_batas_perjadin',
            'role' => 'petugas',
            'status' => 'active',
        ]);

        // Store rejects > 1
        $this->actingAs($admin)->post(route('admin.schedules.store'), [
            'title' => 'Jadwal Melebihi Batas Perjadin',
            'start_time' => '2026-12-10 08:00:00',
            'end_time' => '2026-12-10 17:00:00',
            'origin_location' => 'Kantor BPS Kolaka Utara',
            'destination_location' => 'Lasusua',
            'status' => 'scheduled',
            'perjadin_quota' => 2,
            'perjadin_unit' => 'OK',
        ])->assertSessionHasErrors('perjadin_quota');

        $schedule = Schedule::create([
            'title' => 'Jadwal Valid 0 atau 1',
            'start_time' => '2026-12-10 08:00:00',
            'end_time' => '2026-12-10 17:00:00',
            'location' => 'Lasusua',
            'status' => 'scheduled',
            'perjadin_quota' => 1,
            'perjadin_unit' => 'OK',
        ]);

        $officerRow = ScheduleOfficer::create([
            'schedule_id' => $schedule->id,
            'user_id' => $officer->id,
            'sample_quota' => 1,
            'sample_unit' => 'Rumah Tangga',
            'perjadin_quota' => 1,
            'perjadin_unit' => 'OK',
            'is_active' => true,
        ]);

        // Update header & update officer quota reject > 1 and < 0
        $this->actingAs($admin)->put(route('admin.schedules.update', $schedule), [
            'title' => 'Jadwal Valid 0 atau 1',
            'start_time' => '2026-12-10 08:00:00',
            'end_time' => '2026-12-10 17:00:00',
            'status' => 'scheduled',
            'perjadin_quota' => 2,
            'perjadin_unit' => 'OK',
        ])->assertSessionHasErrors('perjadin_quota');

        $this->actingAs($admin)->post(route('admin.schedules.officers.store', $schedule), [
            'officer_mode' => 'specific',
            'user_id' => $officer->id,
            'perjadin_quota' => 2,
            'perjadin_unit' => 'OK',
        ])->assertSessionHasErrors('perjadin_quota');

        $this->actingAs($admin)->put(route('admin.schedules.officers.update', [$schedule, $officerRow]), [
            'sample_quota' => 2,
            'sample_unit' => 'Rumah Tangga',
            'perjadin_quota' => 2,
            'perjadin_unit' => 'OK',
        ])->assertSessionHasErrors('perjadin_quota');

        $this->actingAs($admin)->put(route('admin.schedules.officers.update', [$schedule, $officerRow]), [
            'sample_quota' => 2,
            'sample_unit' => 'Rumah Tangga',
            'perjadin_quota' => -1,
            'perjadin_unit' => 'OK',
        ])->assertSessionHasErrors('perjadin_quota');

        // 0 and 1 remain accepted cleanly
        $this->actingAs($admin)->put(route('admin.schedules.officers.update', [$schedule, $officerRow]), [
            'sample_quota' => 0,
            'sample_unit' => 'Rumah Tangga',
            'perjadin_quota' => 0,
            'perjadin_unit' => 'OK',
        ])->assertSessionHasNoErrors();
    }

    public function test_admin_can_preview_and_import_schedule_officers_excel_to_replace_existing_data(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Upload Petugas Jadwal',
            'username' => 'admin_upload_sched_off',
            'role' => 'admin',
            'status' => 'active',
        ]);

        $petugasA = User::factory()->create([
            'name' => 'Nurfadilla. NB',
            'username' => 'nurfadillanb_test',
            'nik' => '740822000111',
            'role' => 'petugas',
            'district' => 'Lasusua',
            'status' => 'active',
        ]);

        $petugasB = User::factory()->create([
            'name' => 'Budi Santoso Organik',
            'username' => 'budi_santoso_test',
            'nik' => '198801012015031002',
            'role' => 'pegawai',
            'district' => 'BPS Kolaka Utara',
            'status' => 'active',
        ]);

        $schedule = Schedule::create([
            'title' => 'Agenda Uji Upload Excel Petugas',
            'start_time' => '2026-12-01 08:30:00',
            'end_time' => '2026-12-10 17:00:00',
            'location' => 'Kantor BPS Kolaka Utara → Lasusua',
            'origin_location' => 'Kantor BPS Kolaka Utara',
            'destination_location' => 'Lasusua',
            'status' => 'scheduled',
            'sample_quota' => 5,
            'sample_unit' => 'Rumah Tangga',
            'perjadin_quota' => 1,
            'perjadin_unit' => 'OK',
        ]);

        ScheduleOfficer::create([
            'schedule_id' => $schedule->id,
            'user_id' => $petugasA->id,
            'member_type' => 'mitra',
            'activity_role' => 'PPL',
            'sample_quota' => 0,
            'sample_unit' => 'Rumah Tangga',
            'perjadin_quota' => 1,
            'perjadin_unit' => 'OK',
            'transport_cost' => 170000,
            'destination_location' => 'Lasusua',
            'is_active' => true,
            'notes' => 'Catatan awal tetap aman',
        ]);

        ScheduleOfficer::create([
            'schedule_id' => $schedule->id,
            'user_id' => $petugasB->id,
            'member_type' => 'organik',
            'activity_role' => 'PML',
            'sample_quota' => 2,
            'sample_unit' => 'Rumah Tangga',
            'perjadin_quota' => 1,
            'perjadin_unit' => 'OK',
            'is_active' => true,
        ]);

        // Show page shows Upload Excel button & modal
        $showRes = $this->actingAs($admin)->get(route('admin.schedules.show', $schedule));
        $showRes->assertOk();
        $showRes->assertSee('Upload Excel');
        $showRes->assertSee('uploadScheduleOfficersModal');

        // Petugas cannot preview or import
        $invalidCsv = "No.,Nama Petugas,NIP / ID,Jumlah Sampel\n1,Nama Fiktif Tidak Ada,999999,5\n";
        $badFile = \Illuminate\Http\UploadedFile::fake()->createWithContent('bad_officers.csv', $invalidCsv);

        $this->actingAs($petugasA)
            ->post(route('admin.schedules.officers.import-excel', $schedule), ['excel_file' => $badFile])
            ->assertRedirect(route('petugas.dashboard'));

        // Preview flags unmatched row accurately
        $previewBad = $this->actingAs($admin)->postJson(
            route('admin.schedules.officers.preview-excel', $schedule),
            ['excel_file' => $badFile]
        );
        $previewBad->assertOk();
        $previewBad->assertJsonPath('unmatched_count', 1);
        $previewBad->assertJsonPath('rows.0.is_matched', false);

        // Import with unmatched row aborts and preserves existing 2 rows in DB
        $importBad = $this->actingAs($admin)->post(
            route('admin.schedules.officers.import-excel', $schedule),
            ['excel_file' => $badFile]
        );
        $importBad->assertSessionHas('error');
        $this->assertSame(2, ScheduleOfficer::where('schedule_id', $schedule->id)->count());

        // Valid edited Excel replaces existing officers (drops Petugas B, edits Petugas A & adds duplicate row -> 0/2)
        $validCsv = implode("\n", [
            'No.,Nama Petugas,NIP / ID,Status Keanggotaan,Role,Alokasi,Tgl Pelaksanaan Lapangan,Jumlah Sampel,Satuan Sampel,Jumlah Perjadin,Satuan Perjadin,Biaya Translok (Rp),Uang Harian (Rp),Lokasi Tujuan Perjalanan,Nomor SK,Tanggal SK,Perihal SK,Link Dokumen SK',
            '1,"Nurfadilla. NB",740822000111,Mitra,PPL,Perjadin #1,2026-12-03,15,Keluarga,1,OP,"Rp. 195.000",165000.0,Kecamatan Ranteangin,SK-88/2026,2026-12-01,Lapangan Tahap 1,https://drive.google.com/file/d/tahap1',
            '2,"Nurfadilla. NB",740822000111,Mitra,PPL,Perjadin #2,05/12/2026,20,Keluarga,2,OK,170000,-,Kecamatan Wawo,SK-89/2026,2026-12-02,Lapangan Tahap 2,https://drive.google.com/file/d/tahap2',
        ]) . "\n";

        $validFile = \Illuminate\Http\UploadedFile::fake()->createWithContent('updated_officers.csv', $validCsv);

        $previewOk = $this->actingAs($admin)->postJson(
            route('admin.schedules.officers.preview-excel', $schedule),
            ['excel_file' => $validFile]
        );
        $previewOk->assertOk();
        $previewOk->assertJsonPath('matched_count', 2);
        $previewOk->assertJsonPath('unmatched_count', 0);
        $previewOk->assertJsonPath('rows.0.transport_cost', 195000);
        $previewOk->assertJsonPath('rows.0.daily_allowance', 165000);
        $previewOk->assertJsonPath('rows.1.perjadin_quota', 1); // clamped from 2 -> 1
        $previewOk->assertJsonPath('rows.1.execution_date', '2026-12-05');

        $importOk = $this->actingAs($admin)->post(
            route('admin.schedules.officers.import-excel', $schedule),
            ['excel_file' => $validFile]
        );
        $importOk->assertRedirect();
        $importOk->assertSessionHas('success');

        $updatedRows = ScheduleOfficer::where('schedule_id', $schedule->id)->orderBy('id')->get();
        $this->assertCount(2, $updatedRows);
        $this->assertSame(0, ScheduleOfficer::where('schedule_id', $schedule->id)->where('user_id', $petugasB->id)->count());

        $this->assertSame(15, $updatedRows[0]->sample_quota);
        $this->assertSame('Keluarga', $updatedRows[0]->sample_unit);
        $this->assertSame('OP', $updatedRows[0]->perjadin_unit);
        $this->assertSame(195000, $updatedRows[0]->transport_cost);
        $this->assertSame(165000, $updatedRows[0]->daily_allowance);
        $this->assertSame('Kecamatan Ranteangin', $updatedRows[0]->destination_location);
        $this->assertSame('2026-12-03', $updatedRows[0]->execution_date?->format('Y-m-d'));
        $this->assertSame('SK-88/2026', $updatedRows[0]->sk_number);
        $this->assertSame('Catatan awal tetap aman', $updatedRows[0]->notes);

        $this->assertSame(20, $updatedRows[1]->sample_quota);
        $this->assertSame(1, $updatedRows[1]->perjadin_quota);
        $this->assertSame('OK', $updatedRows[1]->perjadin_unit);
        $this->assertSame(170000, $updatedRows[1]->transport_cost);
        $this->assertNull($updatedRows[1]->daily_allowance);
        $this->assertSame('Kecamatan Wawo', $updatedRows[1]->destination_location);
        $this->assertSame('2026-12-05', $updatedRows[1]->execution_date?->format('Y-m-d'));

        // Duplicated quota 0/2 reflected on Schedule::getOfficerPerjadinInfo
        $schedule->load('scheduleOfficers');
        $info = $schedule->getOfficerPerjadinInfo($petugasA->id);
        $this->assertSame(2, $info['quota']);
        $this->assertSame(0, $info['used']);
        $this->assertSame(2, $info['remaining']);
    }

    public function test_admin_can_create_schedule_with_surat_keputusan_fields(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $officer = User::where('role', 'petugas')->firstOrFail();

        $indexResponse = $this->actingAs($admin)->get(route('admin.schedules.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('2a. Nomor Surat Keputusan');
        $indexResponse->assertSee('2b. Tanggal Surat Keputusan');
        $indexResponse->assertSee('Perihal Surat Keputusan');
        $indexResponse->assertSee('2c. Link Surat Keputusan');
        $indexResponse->assertDontSee('Teks Lengkap Dasar Surat Tugas (Otomatis Terbentuk)');

        $payload = [
            'title' => 'Pelatihan Petugas Susenas SK Baru',
            'officer_ids' => [$officer->id],
            'start_time' => now()->addDays(3)->setTime(8, 30)->format('Y-m-d H:i:s'),
            'end_time' => now()->addDays(3)->setTime(16, 0)->format('Y-m-d H:i:s'),
            'origin_location' => 'Kantor BPS Kabupaten Kolaka Utara',
            'destination_location' => 'Kecamatan Lasusua',
            'status' => 'scheduled',
            'basis_dipa' => 'DIPA Satuan Kerja BPS Kolaka Utara TA 2026 Nomor SP DIPA-054.01.2.667477/2026',
            'sk_number' => 'SK-145/74080/KP.310/2026',
            'sk_date' => '2026-12-03',
            'sk_subject' => 'Penetapan Petugas Lapangan Pendataan Susenas 2026',
            'sk_document_link' => 'https://drive.google.com/file/d/sk-145-kolut/view',
        ];

        $storeResponse = $this->actingAs($admin)->post(route('admin.schedules.store'), $payload);
        $storeResponse->assertRedirect(route('admin.schedules.index'));

        $this->assertDatabaseHas('schedules', [
            'title' => $payload['title'],
            'basis_dipa' => $payload['basis_dipa'],
            'sk_number' => $payload['sk_number'],
            'sk_subject' => $payload['sk_subject'],
            'sk_document_link' => $payload['sk_document_link'],
        ]);

        $schedule = Schedule::where('title', $payload['title'])->firstOrFail();
        $this->assertEquals('2026-12-03', $schedule->sk_date?->toDateString());

        $scheduleOfficer = ScheduleOfficer::where('schedule_id', $schedule->id)
            ->where('user_id', $officer->id)
            ->firstOrFail();
        $this->assertSame($payload['sk_number'], $scheduleOfficer->sk_number);
        $this->assertEquals('2026-12-03', $scheduleOfficer->sk_date?->toDateString());
        $this->assertSame($payload['sk_subject'], $scheduleOfficer->sk_subject);
        $this->assertSame($payload['sk_document_link'], $scheduleOfficer->sk_document_link);

        $showResponse = $this->actingAs($admin)->get(route('admin.schedules.show', $schedule));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Surat Keputusan');
        $showResponse->assertSee($payload['sk_number']);
        $showResponse->assertSee('Perihal');
        $showResponse->assertSee($payload['sk_subject']);
        $showResponse->assertSee('Buka Link Surat Keputusan');
        $showResponse->assertSee($payload['sk_document_link']);
    }

    public function test_admin_schedule_origin_location_dropdown_and_dynamic_officer_resolution(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $petugasA = User::factory()->create([
            'name' => 'Petugas Wilayah Wawo',
            'username' => 'petugas_wawo_origin',
            'role' => 'petugas',
            'district' => 'Lasusua',
            'status' => 'active',
        ]);

        $petugasB = User::factory()->create([
            'name' => 'Petugas Wilayah Pakue Utara',
            'username' => 'petugas_pakue_origin',
            'role' => 'petugas',
            'district' => 'Pakue Utara',
            'status' => 'active',
        ]);

        $assignment = Assignment::create([
            'title' => 'Pelatihan Wilayah Dinamis',
            'status' => 'ongoing',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-20',
            'location' => 'Kabupaten Kolaka Utara',
            'created_by' => $admin->id,
        ]);

        AssignmentOfficer::create([
            'assignment_id' => $assignment->id,
            'user_id' => $petugasA->id,
            'member_type' => 'Mitra',
            'origin_location' => 'Lasusua',
            'destination_location' => 'Kecamatan Wawo',
            'activity_role' => 'PPL',
            'status' => 'pending',
        ]);

        $indexRes = $this->actingAs($admin)->get(route('admin.schedules.index'));
        $indexRes->assertOk();
        $indexRes->assertSee('id="create_sched_origin_location"', false);
        $indexRes->assertSee('id="edit_sched_origin_location"', false);
        $indexRes->assertSee(Schedule::ORIGIN_KANTOR_BPS);
        $indexRes->assertSee(Schedule::ORIGIN_WILAYAH_TUGAS);

        $storeRes = $this->actingAs($admin)->post(route('admin.schedules.store'), [
            'title' => 'Rapat Evaluasi Asal Dinamis',
            'assignment_id' => $assignment->id,
            'officer_ids' => [$petugasA->id, $petugasB->id],
            'start_time' => '2026-12-05 08:30:00',
            'end_time' => '2026-12-05 15:00:00',
            'origin_location' => Schedule::ORIGIN_WILAYAH_TUGAS,
            'destination_location' => 'Kantor BPS Kolaka Utara',
            'status' => 'scheduled',
            'perjadin_quota' => 1,
            'perjadin_unit' => 'OK',
        ]);
        $storeRes->assertRedirect(route('admin.schedules.index'));

        $schedule = Schedule::where('title', 'Rapat Evaluasi Asal Dinamis')->firstOrFail();
        $this->assertSame(Schedule::ORIGIN_WILAYAH_TUGAS, $schedule->origin_location);

        $showRes = $this->actingAs($admin)->get(route('admin.schedules.show', $schedule));
        $showRes->assertOk();
        $showRes->assertSee('id="show_edit_origin_location"', false);
        $showRes->assertSee(Schedule::ORIGIN_WILAYAH_TUGAS);

        $this->assertSame('Kecamatan Wawo', $schedule->resolveOfficerOriginLocation($petugasA->id));
        $this->assertSame('Pakue Utara', $schedule->resolveOfficerOriginLocation($petugasB->id));

        $reportIndexA = $this->actingAs($petugasA)->get(route('petugas.reports.index'));
        $reportIndexA->assertOk();
        $schedDataA = collect($reportIndexA->viewData('mySchedules'))->firstWhere('id', $schedule->id);
        $this->assertSame('Kecamatan Wawo', $schedDataA['origin_location']);

        $submitRes = $this->actingAs($petugasA)->post(route('petugas.reports.store'), [
            'assignment_id' => $assignment->id,
            'schedule_id' => $schedule->id,
            'activity_title' => 'Rapat Evaluasi Asal Dinamis',
            'activity_date' => '2026-12-05',
            'signing_date' => '2026-12-05',
            'signing_city' => 'Lasusua',
            'work_description' => 'Mengikuti rapat evaluasi.',
            'action_type' => 'submitted',
            'skip_photo_for_testing' => 1,
        ]);
        $submitRes->assertRedirect();

        $reportA = OfficerReport::where('schedule_id', $schedule->id)
            ->where('user_id', $petugasA->id)
            ->firstOrFail();
        $this->assertSame('Kecamatan Wawo', $reportA->origin_location);
        $this->assertStringContainsString(
            'Biaya translok dari Kecamatan Wawo ke Kantor BPS Kolaka Utara',
            $reportA->resolved_expense_items[0]['description']
        );
    }

    public function test_assignment_new_template_matches_nik_nip_and_pulls_wilayah_asal_from_user_management(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $mitra = User::factory()->create([
            'name' => 'Abd. Muis Test',
            'username' => 'abd_muis_test',
            'nik' => '7408011122330001',
            'role' => 'petugas',
            'district' => 'Lasusua',
            'status' => 'active',
        ]);

        $organik = User::factory()->create([
            'name' => 'Asma Organik Test',
            'username' => 'asma_organik_test',
            'nik' => '19950101 202012 2 001',
            'role' => 'pegawai',
            'district' => 'BPS Kolaka Utara',
            'status' => 'active',
        ]);

        $assignment = Assignment::create([
            'title' => 'Pendataan Lapangan Profil Responden Pertanian 2026',
            'status' => 'ongoing',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-15',
            'location' => 'Kabupaten Kolaka Utara',
            'created_by' => $admin->id,
        ]);

        $schedule = Schedule::create([
            'title' => 'Agenda Uji Import Baru',
            'assignment_id' => $assignment->id,
            'start_time' => '2026-12-05 08:00:00',
            'end_time' => '2026-12-05 17:00:00',
            'location' => 'Wawo',
            'origin_location' => Schedule::ORIGIN_KANTOR_BPS,
            'destination_location' => 'Wawo',
            'status' => 'scheduled',
        ]);

        $csv = "\xEF\xBB\xBF" .
            "NO,Nama Petugas,NIK/NIP,Role,Wilayah Tugas,Nama Kegiatan\n" .
            "1,\"Abd. Muis Test\",\"7408011122330001\",PPL,Wawo,\"Pendataan Lapangan Profil Responden Pertanian 2026\"\n" .
            "2,\"Nama Beda Tapi NIP Cocok\",\"199501012020122001\",PML,Wawo,\"Pendataan Lapangan Profil Responden Pertanian 2026\"\n";

        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('template_survei_baru.csv', $csv);

        $previewRes = $this->actingAs($admin)->postJson(route('admin.assignments.preview-excel'), [
            'excel_file' => $file,
        ]);
        $previewRes->assertOk();
        $previewRes->assertJsonPath('success', true);
        $previewRes->assertJsonPath('total_samples', 0);
        $this->assertEqualsCanonicalizing([$mitra->id, $organik->id], $previewRes->json('matched_officer_ids'));

        $importRes = $this->actingAs($admin)->post(route('admin.assignments.import'), [
            'excel_file' => $file,
            'assignment_id' => $assignment->id,
            'schedule_id' => $schedule->id,
        ]);
        $importRes->assertRedirect();
        $importRes->assertSessionHas('success');

        $this->assertDatabaseHas('assignment_officers', [
            'assignment_id' => $assignment->id,
            'user_id' => $mitra->id,
            'member_type' => 'Mitra',
            'origin_location' => 'Lasusua',
            'destination_location' => 'Wawo',
            'activity_role' => 'PPL',
        ]);

        $this->assertDatabaseHas('assignment_officers', [
            'assignment_id' => $assignment->id,
            'user_id' => $organik->id,
            'member_type' => 'Organik',
            'origin_location' => 'BPS Kolaka Utara',
            'destination_location' => 'Wawo',
            'activity_role' => 'PML',
        ]);
    }
}
