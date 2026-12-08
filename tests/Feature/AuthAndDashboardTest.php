<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('SIMPEL');
        $response->assertSee('Masuk ke Sistem');
    }

    public function test_admin_can_authenticate_and_access_admin_dashboard(): void
    {
        $admin = User::where('role', 'admin')->first();

        $response = $this->post('/login', [
            'login' => $admin->username,
            'password' => 'admin123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);

        $dashResponse = $this->actingAs($admin)->get(route('admin.dashboard'));
        $dashResponse->assertStatus(200);
        $dashResponse->assertSee('Dashboard Monitoring');
        $dashResponse->assertSee('Petugas Lapangan');
        $dashResponse->assertDontSee('Laporan Perjadin Petugas Menunggu Pemeriksaan / ACC Admin');

        $petugas = User::where('role', 'petugas')->first();
        if ($petugas) {
            \App\Models\OfficerReport::create([
                'user_id' => $petugas->id,
                'officer_name' => $petugas->name,
                'activity_title' => 'Laporan Uji Dashboard',
                'activity_date' => now(),
                'work_description' => 'Uji dashboard tanpa banner laporan masuk.',
                'status' => 'submitted',
            ]);

            $this->actingAs($admin)
                ->get(route('admin.dashboard'))
                ->assertStatus(200)
                ->assertDontSee('Laporan Perjadin Petugas Menunggu Pemeriksaan / ACC Admin');
        }
    }

    public function test_petugas_cannot_access_admin_dashboard(): void
    {
        $petugas = User::where('role', 'petugas')->first();

        $response = $this->actingAs($petugas)->get(route('admin.dashboard'));
        $response->assertRedirect(route('petugas.dashboard'));
    }

    public function test_petugas_can_authenticate_and_access_petugas_dashboard(): void
    {
        $petugas = User::where('role', 'petugas')->first();

        $response = $this->post('/login', [
            'login' => $petugas->username,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('petugas.dashboard'));
        $this->assertAuthenticatedAs($petugas);

        $dashResponse = $this->actingAs($petugas)->get(route('petugas.dashboard'));
        $dashResponse->assertStatus(200);
        $dashResponse->assertSee('Beranda Petugas');
    }

    public function test_petugas_can_authenticate_using_email_and_spaces(): void
    {
        $petugas = User::where('role', 'petugas')->first();

        $response = $this->post('/login', [
            'login' => ' ' . strtoupper($petugas->email) . ' ',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('petugas.dashboard'));
        $this->assertAuthenticatedAs($petugas);
    }

    public function test_mitra_petugas_can_authenticate_with_default_passwords(): void
    {
        $mitra = User::create([
            'name' => 'Mitra Lapangan',
            'username' => '740899999999',
            'email' => 'mitra.lapangan@gmail.com',
            'password' => \Illuminate\Support\Facades\Hash::make('bps7408'),
            'role' => 'petugas',
            'status' => 'active',
        ]);

        $response = $this->post('/login', [
            'login' => 'mitra.lapangan@gmail.com',
            'password' => 'bps7408',
        ]);
        $response->assertRedirect(route('petugas.dashboard'));
        $this->assertAuthenticatedAs($mitra);

        $this->post('/logout');

        $response2 = $this->post('/login', [
            'login' => 'mitra.lapangan@gmail.com',
            'password' => 'password',
        ]);
        $response2->assertRedirect(route('petugas.dashboard'));
        $this->assertAuthenticatedAs($mitra);
    }

    public function test_user_can_logout(): void
    {
        $user = User::first();

        $response = $this->actingAs($user)->post('/logout');
        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_user_can_update_profile(): void
    {
        $user = User::first();

        $response = $this->actingAs($user)->put(route('profile.update'), [
            'name' => 'Nama Baru Diperbarui',
            'email' => 'emailbaru@spkrt.go.id',
            'phone' => '089988776655',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Baru Diperbarui',
            'email' => 'emailbaru@spkrt.go.id',
        ]);
    }

    public function test_petugas_and_pegawai_cannot_update_email_or_password(): void
    {
        $petugas = User::where('role', 'petugas')->first();
        if (! $petugas) {
            $petugas = User::factory()->create(['role' => 'petugas', 'email' => 'petugas_test@bps.go.id']);
        }

        $originalEmail = $petugas->email;

        // Coba ganti email sebagai petugas
        $response = $this->actingAs($petugas)->put(route('profile.update'), [
            'name' => 'Nama Petugas Baru',
            'email' => 'hacked_email@spkrt.go.id',
            'phone' => '081234567899',
        ]);

        $response->assertSessionHas('success');
        // Email harus tetap email asli, tidak boleh berubah
        $this->assertDatabaseHas('users', [
            'id' => $petugas->id,
            'name' => 'Nama Petugas Baru',
            'email' => $originalEmail,
        ]);

        // Coba ganti password sebagai petugas
        $pwdResponse = $this->actingAs($petugas)->put(route('profile.password.update'), [
            'current_password' => 'password',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $pwdResponse->assertSessionHas('error');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('admin.dashboard'));
        $response->assertRedirect(route('login'));

        $petugasResponse = $this->get(route('petugas.dashboard'));
        $petugasResponse->assertRedirect(route('login'));
    }
}
