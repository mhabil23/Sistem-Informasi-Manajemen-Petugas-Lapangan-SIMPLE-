<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MitraExcelImportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $petugas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Administrator SIMPLE',
            'username' => 'admin_test',
            'email' => 'admin_test@bps.go.id',
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->petugas = User::factory()->create([
            'name' => 'Abd. Muis',
            'username' => 'muismustaming@gmail.com',
            'email' => 'muismustaming@gmail.com',
            'role' => 'petugas',
            'status' => 'active',
        ]);
    }

    public function test_admin_can_download_mitra_template(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.users.template-mitra'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Disposition', 'attachment; filename=Template_Daftar_Mitra_SIMPEL.csv');
        $content = $response->streamedContent();
        $this->assertStringContainsString('SOBAT ID', $content);
        $this->assertStringContainsString('Nama Lengkap', $content);
        $this->assertStringContainsString('ahmadfauziliwang@gmail.com', $content);
    }

    public function test_admin_can_import_mitra_from_csv(): void
    {
        $csvContent = "\xEF\xBB\xBF" .
            "SOBAT ID,Nama Lengkap,Email,No Telp,Posisi,Alamat Kecamatan,Alamat Desa/Kel,Alamat Detail,Jenis Kelamin,Tempat Tanggal Lahir,Pendidikan\n" .
            "740822020003,Ahmad Fauzi,ahmadfauziliwang@gmail.com,082188167081,Mitra Pendataan,Lasusua,Lasusua,Dusun 2,Laki-Laki,\"JENEPONTO, 23 Januari 1993\",Tamat SMA/Sederajat\n" .
            "740822020017,Marjainah,marjaina@gmail.com,082393703204,Mitra Pendataan,Watunohu,Watunohu,Dusun 1,Perempuan,\"KOLAKA UTARA, 15 Oktober 1990\",Tamat SMA/Sederajat\n";

        $file = UploadedFile::fake()->createWithContent('daftar_mitra_test.csv', $csvContent);

        $response = $this->actingAs($this->admin)->post(route('admin.users.import-mitra'), [
            'excel_file' => $file,
        ]);

        $response->assertSessionHas('success');
        $response->assertRedirect();

        // Verifikasi akun dibuat di database
        $user1 = User::where('sobat_id', '740822020003')->first();
        $this->assertNotNull($user1);
        $this->assertEquals('Ahmad Fauzi', $user1->name);
        $this->assertEquals('ahmadfauziliwang@gmail.com', $user1->email);
        $this->assertEquals('petugas', $user1->role);
        $this->assertEquals('active', $user1->status);
        $this->assertEquals('Lasusua', $user1->district);
        $this->assertTrue(Hash::check('bps7408', $user1->password));

        $user2 = User::where('sobat_id', '740822020017')->first();
        $this->assertNotNull($user2);
        $this->assertEquals('Marjainah', $user2->name);
        $this->assertEquals('marjaina@gmail.com', $user2->email);
        $this->assertTrue(Hash::check('bps7408', $user2->password));
    }

    public function test_imported_mitra_can_login_with_sobat_id_and_default_password(): void
    {
        $user = User::factory()->create([
            'name' => 'Ahmad Fauzi',
            'username' => '740822020003',
            'sobat_id' => '740822020003',
            'email' => 'ahmadfauziliwang@gmail.com',
            'password' => Hash::make('bps7408'),
            'role' => 'petugas',
            'status' => 'active',
        ]);

        $response = $this->post(route('login.post'), [
            'login' => '740822020003',
            'password' => 'bps7408',
        ]);

        $response->assertRedirect(route('petugas.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_imported_mitra_can_login_with_email_and_default_password(): void
    {
        $user = User::factory()->create([
            'name' => 'Marjainah',
            'username' => 'marjainah_mitra',
            'sobat_id' => '740822020017',
            'email' => 'marjaina@gmail.com',
            'password' => Hash::make('bps7408'),
            'role' => 'petugas',
            'status' => 'active',
        ]);

        $response = $this->post(route('login.post'), [
            'login' => 'marjaina@gmail.com',
            'password' => 'bps7408',
        ]);

        $response->assertRedirect(route('petugas.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_petugas_cannot_access_import_mitra(): void
    {
        $file = UploadedFile::fake()->create('test.csv', 10);

        $response = $this->actingAs($this->petugas)->post(route('admin.users.import-mitra'), [
            'excel_file' => $file,
        ]);

        $response->assertRedirect(route('petugas.dashboard'));
    }

    public function test_admin_can_preview_mitra_from_excel_or_csv(): void
    {
        $csvContent = "\xEF\xBB\xBF" .
            "SOBAT ID,Nama Lengkap,Email,No Telp,Posisi,Alamat Kecamatan,Alamat Desa/Kel\n" .
            "740822020003,Ahmad Fauzi,ahmadfauziliwang@gmail.com,082188167081,Mitra Pendataan,Lasusua,Lasusua\n" .
            "740822020099,Abd. Muis,muismustaming@gmail.com,085242771288,Mitra Pendataan,Pakue Utara,Pakue\n";

        $file = UploadedFile::fake()->createWithContent('daftar_mitra_preview.csv', $csvContent);

        $response = $this->actingAs($this->admin)->postJson(route('admin.users.preview-mitra'), [
            'excel_file' => $file,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'count' => 2,
            'new_count' => 1,
            'existing_count' => 1,
        ]);

        $mitraList = $response->json('mitra');
        $this->assertCount(2, $mitraList);
        $this->assertEquals('Ahmad Fauzi', $mitraList[0]['name']);
        $this->assertFalse($mitraList[0]['is_existing']);
        $this->assertEquals('Abd. Muis', $mitraList[1]['name']);
        $this->assertTrue($mitraList[1]['is_existing']);
    }

    public function test_admin_can_import_only_selected_mitra_from_preview_checklist(): void
    {
        // Hanya memilih 1 mitra untuk diimpor, mitra kedua tidak dicentang
        $selectedMitra = [
            [
                'name' => 'Bambang Sudirman',
                'sobat_id' => '740822020088',
                'email' => 'bambang.sudirman@gmail.com',
                'phone' => '081234567888',
                'district' => 'Kodeoha',
                'village' => 'Meletumbo',
                'position' => 'Mitra Pendataan',
                'nik' => '7408021010900001',
                'address' => '',
                'gender' => '',
                'birth_info' => '',
                'education' => '',
            ]
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.users.import-mitra'), [
            'selected_mitra_json' => json_encode($selectedMitra),
        ]);

        $response->assertSessionHas('success');
        $response->assertRedirect();

        // Bambang harus berhasil dibuat
        $this->assertDatabaseHas('users', [
            'sobat_id' => '740822020088',
            'name' => 'Bambang Sudirman',
            'email' => 'bambang.sudirman@gmail.com',
            'role' => 'petugas',
        ]);
    }

    public function test_mitra_excel_template_and_import_support_nik_nip_and_display_column_in_users_table(): void
    {
        // 1. Both CSV and XLSX templates include NIK / NIP right after Nama Lengkap
        $csvTemplate = $this->actingAs($this->admin)->get(route('admin.users.template-mitra'));
        $csvTemplate->assertOk();
        $csvContent = $csvTemplate->streamedContent();
        $this->assertStringContainsString('NIK / NIP', $csvContent);

        $xlsxTemplate = $this->actingAs($this->admin)->get(route('admin.users.template-mitra', ['format' => 'xlsx']));
        $xlsxTemplate->assertOk();
        $xlsxTemplate->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('Template_Daftar_Mitra_SIMPEL.xlsx', (string) $xlsxTemplate->headers->get('Content-Disposition'));

        $tmpXlsx = tempnam(sys_get_temp_dir(), 'tpl_mitra_test_') . '.xlsx';
        file_put_contents($tmpXlsx, $xlsxTemplate->streamedContent());
        try {
            $rawRows = app(\App\Services\SimpleExcelParser::class)->getRawXlsxRows($tmpXlsx);
            $this->assertNotEmpty($rawRows);
            $this->assertSame('Nama Lengkap', $rawRows[0]['B'] ?? null);
            $this->assertSame('NIK / NIP', $rawRows[0]['C'] ?? null);
            $this->assertSame('Jabatan', $rawRows[0]['F'] ?? null);
            $this->assertSame('Pangkat/Golongan', $rawRows[0]['G'] ?? null);
            $this->assertSame('7408012301930001', $rawRows[1]['C'] ?? null);
            $this->assertSame('199010152015032001', $rawRows[2]['C'] ?? null);
        } finally {
            @unlink($tmpXlsx);
        }

        // 2. Importing Excel/CSV with NIK / NIP column populates new users & updates existing users
        $csvImport = "\xEF\xBB\xBF" .
            "SOBAT ID,Nama Lengkap,NIK / NIP,Email,No Telp,Posisi,Alamat Kecamatan\n" .
            "740822020111,Petugas Baru NIK,7408011505950001,baru.nik@bps.go.id,081200001111,Mitra Pendataan,Lasusua\n" .
            ",Abd. Muis,199002122019031001,muismustaming@gmail.com,085242771288,Pegawai Organik,BPS Kolaka Utara\n";

        $file = UploadedFile::fake()->createWithContent('import_nik_nip.csv', $csvImport);

        $importRes = $this->actingAs($this->admin)->post(route('admin.users.import-mitra'), [
            'excel_file' => $file,
        ]);
        $importRes->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'email' => 'baru.nik@bps.go.id',
            'nik' => '7408011505950001',
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $this->petugas->id,
            'nik' => '199002122019031001',
        ]);

        // 3. Users table displays NIK / NIP column after PENGGUNA with imported values
        $indexRes = $this->actingAs($this->admin)->get(route('admin.users.index'));
        $indexRes->assertOk();
        $indexRes->assertSeeInOrder(['PENGGUNA', 'NIK / NIP', 'STATUS']);
        $indexRes->assertSee('7408011505950001');
        $indexRes->assertSee('199002122019031001');
    }

    public function test_mitra_excel_imports_jabatan_and_pangkat_golongan_and_syncs_to_perjadin_pdf(): void
    {
        $csvImport = "\xEF\xBB\xBF" .
            "SOBAT ID,Nama Lengkap,NIK / NIP,Email,No Telp,Jabatan,Pangkat/Golongan,Alamat Kecamatan\n" .
            "740822020222,Narendra Uji,74080123030400004,narendra.uji@bps.go.id,081234567890,Statistisi Ahli Pertama,Penata Muda / IIIa,Lasusua\n";

        $file = UploadedFile::fake()->createWithContent('import_jabatan_pangkat.csv', $csvImport);

        // Preview JSON contains parsed rank & position
        $previewRes = $this->actingAs($this->admin)->postJson(route('admin.users.preview-mitra'), [
            'excel_file' => $file,
        ]);
        $previewRes->assertOk();
        $previewRes->assertJsonPath('mitra.0.position', 'Statistisi Ahli Pertama');
        $previewRes->assertJsonPath('mitra.0.rank', 'Penata Muda / IIIa');

        // Import saves rank & position to database
        $this->actingAs($this->admin)->post(route('admin.users.import-mitra'), [
            'excel_file' => $file,
        ])->assertSessionHas('success');

        $importedUser = User::where('email', 'narendra.uji@bps.go.id')->firstOrFail();
        $this->assertSame('Statistisi Ahli Pertama', $importedUser->position);
        $this->assertSame('Penata Muda / IIIa', $importedUser->rank);

        // Existing OfficerReport with placeholder rank/position pulls from User profile in PDF view
        $report = \App\Models\OfficerReport::create([
            'report_number' => 'LAP/2026/8801',
            'user_id' => $importedUser->id,
            'officer_name' => $importedUser->name,
            'officer_nip' => $importedUser->nik,
            'officer_rank' => '-',
            'officer_position' => 'Pegawai BPS Kabupaten Kolaka Utara',
            'activity_date' => '2026-12-04',
            'activity_title' => 'Survei Uji Pangkat Jabatan',
            'work_description' => 'Melaksanakan pendataan lapangan.',
            'status' => 'submitted',
        ]);

        $this->assertSame('Penata Muda / IIIa', $report->resolved_officer_rank);
        $this->assertSame('Statistisi Ahli Pertama', $report->resolved_officer_position);

        $pdfHtml = view('pdf.officer_report', ['report' => $report->fresh('user')])->render();
        $this->assertStringContainsString('Penata Muda / IIIa', $pdfHtml);
        $this->assertStringContainsString('Statistisi Ahli Pertama', $pdfHtml);
    }

    public function test_mitra_positions_pendataan_or_pengolahan_normalize_to_mitra_only(): void
    {
        $csvImport = "\xEF\xBB\xBF" .
            "SOBAT ID,Nama Lengkap,NIK / NIP,Email,No Telp,Jabatan,Alamat Kecamatan\n" .
            "740822020333,Siti Nurhaliza,74080123030400005,siti.pendataan@bps.go.id,081234567891,Mitra Pendataan,Lasusua\n" .
            "740822020334,Budi Santoso,74080123030400006,budi.gabungan@bps.go.id,081234567892,\"Mitra (Pendataan dan Pengolahan)\",Pakue\n";

        $file = UploadedFile::fake()->createWithContent('import_mitra_only.csv', $csvImport);

        $previewRes = $this->actingAs($this->admin)->postJson(route('admin.users.preview-mitra'), [
            'excel_file' => $file,
        ]);
        $previewRes->assertOk();
        $previewRes->assertJsonPath('mitra.0.position', 'Mitra');
        $previewRes->assertJsonPath('mitra.1.position', 'Mitra');

        $this->actingAs($this->admin)->post(route('admin.users.import-mitra'), [
            'excel_file' => $file,
        ])->assertSessionHas('success');

        $siti = User::where('email', 'siti.pendataan@bps.go.id')->firstOrFail();
        $budi = User::where('email', 'budi.gabungan@bps.go.id')->firstOrFail();
        $this->assertSame('Mitra', $siti->position);
        $this->assertSame('Mitra', $budi->position);

        // Existing legacy OfficerReport still storing 'Mitra Pendataan' resolves to 'Mitra' in PDF
        $legacyReport = \App\Models\OfficerReport::create([
            'report_number' => 'LAP/2026/8802',
            'user_id' => $siti->id,
            'officer_name' => $siti->name,
            'officer_nip' => $siti->nik,
            'officer_rank' => '-',
            'officer_position' => 'Mitra Pendataan',
            'activity_date' => '2026-12-05',
            'activity_title' => 'Survei Uji Jabatan Mitra',
            'work_description' => 'Melaksanakan pendataan lapangan.',
            'status' => 'submitted',
        ]);

        $this->assertSame('Mitra', $legacyReport->resolved_officer_position);
        $pdfHtml = view('pdf.officer_report', ['report' => $legacyReport->fresh('user')])->render();
        $this->assertStringContainsString('<td class="val-col">Mitra</td>', $pdfHtml);
        $this->assertStringNotContainsString('Mitra Pendataan', $pdfHtml);
    }
}
