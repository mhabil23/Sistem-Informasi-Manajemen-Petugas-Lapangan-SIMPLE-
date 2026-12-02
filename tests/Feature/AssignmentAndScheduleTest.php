<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\AssignmentOfficer;
use App\Models\Schedule;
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
            'perjadin_quota' => 2,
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
            'perjadin_quota' => 2,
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
        $this->assertEquals(2, $scheduleOfficer->perjadin_quota);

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
            'perjadin_quota' => 2,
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
            'perjadin_quota' => 3,
            'perjadin_unit' => 'OK',
            'sync_to_officers' => '1',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertStringContainsString('berhasil disinkronkan', session('success'));

        $so = \App\Models\ScheduleOfficer::where('schedule_id', $schedule->id)->where('user_id', $officer->id)->first();
        $this->assertEquals(15, $so->sample_quota);
        $this->assertEquals(3, $so->perjadin_quota);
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
        $this->assertStringContainsString('Nama Petugas', $csvContent);
        $this->assertStringContainsString('Status', $csvContent);
        $this->assertStringContainsString('Role', $csvContent);
        $this->assertStringContainsString('Wilayah Asal', $csvContent);
        $this->assertStringContainsString('Wilayah Tugas', $csvContent);
        $this->assertStringContainsString('Abd. Muis', $csvContent);
        $this->assertStringContainsString('Mitra', $csvContent);
        $this->assertStringContainsString('Organik', $csvContent);

        // 2. Download XLSX
        $xlsxResponse = $this->actingAs($admin)->get(route('admin.assignments.template.download', ['format' => 'xlsx']));
        $xlsxResponse->assertOk();
        $xlsxContent = $xlsxResponse->streamedContent();
        $this->assertNotEmpty($xlsxContent);

        // Verify valid zip archive
        $tmpFile = tempnam(sys_get_temp_dir(), 'test_tpl_') . '.xlsx';
        file_put_contents($tmpFile, $xlsxContent);

        $parser = app(\App\Services\SimpleExcelParser::class);
        $parsed = $parser->parse($tmpFile);
        @unlink($tmpFile);

        $this->assertNotEmpty($parsed);
        $first = $parsed[0];
        $this->assertEquals('Abd. Muis', $first['nama_petugas']);
        $this->assertEquals('Mitra', $first['status']);
        $this->assertEquals('PPL', $first['role']);
        $this->assertEquals('Lasusua', $first['wilayah_asal']);
        $this->assertEquals('Wawo', $first['wilayah_tugas']);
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
}
