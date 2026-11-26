<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusUser;
use App\Models\Bidang;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_make_admin_dapat_membuat_admin_lewat_opsi(): void
    {
        $this->artisan('make:admin', [
            '--name' => 'Super Admin',
            '--email' => 'superadmin@disperkim.go.id',
            '--password' => 'secret12345',
            '--nip' => '198501012010011001',
            '--no-whatsapp' => '081299998888',
        ])
            ->assertSuccessful()
            ->expectsOutputToContain("Akun admin 'Super Admin' (superadmin@disperkim.go.id) berhasil dibuat.");

        $admin = User::where('email', 'superadmin@disperkim.go.id')->first();
        $this->assertNotNull($admin);
        $this->assertSame('Super Admin', $admin->name);
        $this->assertSame(Role::Admin, $admin->role);
        $this->assertSame(StatusUser::Aktif, $admin->status);
        $this->assertSame('Administrator', $admin->jabatan_lengkap);
        $this->assertTrue(Hash::check('secret12345', $admin->password));
        $this->assertFalse($admin->wajib_ganti_sandi);
    }

    public function test_command_app_create_admin_alias_berjalan(): void
    {
        $this->artisan('app:create-admin', [
            '--name' => 'Admin Alias',
            '--email' => 'adminalias@disperkim.go.id',
            '--password' => 'secret12345',
        ])
            ->assertSuccessful()
            ->expectsOutputToContain("Akun admin 'Admin Alias' (adminalias@disperkim.go.id) berhasil dibuat.");

        $this->assertTrue(User::where('email', 'adminalias@disperkim.go.id')->exists());
    }

    public function test_command_make_admin_dapat_berjalan_interaktif(): void
    {
        $this->artisan('make:admin')
            ->expectsQuestion('Nama lengkap admin', 'Admin Interaktif')
            ->expectsQuestion('Alamat email admin', 'interaktif@disperkim.go.id')
            ->expectsQuestion('Kata sandi admin (minimal 8 karakter)', 'password123')
            ->assertSuccessful()
            ->expectsOutputToContain("Akun admin 'Admin Interaktif' (interaktif@disperkim.go.id) berhasil dibuat.");

        $admin = User::where('email', 'interaktif@disperkim.go.id')->first();
        $this->assertNotNull($admin);
        $this->assertSame(Role::Admin, $admin->role);
    }

    public function test_command_make_admin_menolak_email_duplikat(): void
    {
        User::factory()->create(['email' => 'admin@disperkim.go.id']);

        $this->artisan('make:admin', [
            '--name' => 'Admin Baru',
            '--email' => 'admin@disperkim.go.id',
            '--password' => 'password123',
        ])
            ->assertFailed()
            ->expectsOutputToContain('Email "admin@disperkim.go.id" sudah terdaftar.');
    }

    public function test_command_make_admin_menolak_password_pendek(): void
    {
        $this->artisan('make:admin', [
            '--name' => 'Admin Pendek',
            '--email' => 'pendek@disperkim.go.id',
            '--password' => '123',
        ])
            ->assertFailed()
            ->expectsOutputToContain('Kata sandi minimal 8 karakter.');
    }

    public function test_admin_hasil_command_bisa_login_dengan_email_dan_username(): void
    {
        $this->artisan('make:admin', [
            '--name' => 'Admin Login',
            '--email' => 'admin.utama@disperkim.go.id',
            '--password' => 'kuncirahasia',
        ])->assertSuccessful();

        // Login menggunakan email lengkap
        $this->post('/login', [
            'email' => 'admin.utama@disperkim.go.id',
            'password' => 'kuncirahasia',
        ])->assertRedirect(route('dashboard'));

        $this->post('/logout');

        // Login menggunakan username prefix (admin.utama) tanpa alias map
        $this->post('/login', [
            'username' => 'admin.utama',
            'password' => 'kuncirahasia',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_database_seeder_tidak_menjalankan_demo_users_di_production(): void
    {
        App::detectEnvironment(fn () => 'production');

        (new DatabaseSeeder)->run();

        // Bidang & instruksi tetap dibuat
        $this->assertTrue(Bidang::where('kode_bidang', 'SEK')->exists());
        // Tidak ada user demo yang terbuat
        $this->assertSame(0, User::count());
    }

    public function test_database_seeder_menjalankan_demo_users_di_local_atau_testing(): void
    {
        App::detectEnvironment(fn () => 'testing');

        (new DatabaseSeeder)->run();

        // Di testing / local, akun demo terbuat
        $this->assertGreaterThan(0, User::count());
    }
}
