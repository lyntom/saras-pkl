<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusUser;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use Tests\TestCase;

class WajibGantiSandiTest extends TestCase
{
    use RefreshDatabase;

    #[DataProviderExternal(KataSandiProfilTest::class, 'peranProvider')]
    public function test_semua_role_dibatasi_sampai_sandi_berhasil_diganti(Role $role, string $status): void
    {
        $user = User::factory()->create(['role' => $role, 'status_jabatan' => $status, 'wajib_ganti_sandi' => true]);
        $this->actingAs($user);
        $prefix = $user->viewPrefix();
        foreach (['/dashboard', '/profil', '/profile', '/'.$prefix.'/dashboard', '/'.$prefix.'/profil', '/'.$prefix.'/profile'] as $url) {
            $this->get($url)->assertRedirect(route('profil.password.edit'));
        }
        $this->get(route('profil.password.edit'))->assertOk()->assertSee('Anda wajib mengganti kata sandi')
            ->assertSee(route('profil.password'), false)->assertDontSee(route('profil.foto.update'), false);
        $this->from(route('profil.password.edit'))->put(route('profil.password'), [
            'current_password' => 'salah', 'password' => 'sandi-pribadi-123', 'password_confirmation' => 'sandi-pribadi-123',
        ])->assertRedirect(route('profil.password.edit'))->assertSessionHasErrors('current_password');
        $this->assertTrue($user->fresh()->wajib_ganti_sandi);
        $this->put(route('profil.password'), [
            'current_password' => 'password', 'password' => 'password', 'password_confirmation' => 'password',
        ])->assertSessionHasErrors('password');
        $this->assertTrue($user->fresh()->wajib_ganti_sandi);
        $this->put(route('profil.password'), [
            'current_password' => 'password', 'password' => 'sandi-pribadi-123', 'password_confirmation' => 'sandi-pribadi-123',
        ])->assertRedirect(route('profil.edit'))->assertSessionHasNoErrors();
        $this->assertFalse($user->fresh()->wajib_ganti_sandi);
        $this->assertTrue(Hash::check('sandi-pribadi-123', $user->fresh()->password));
        $this->get('/dashboard')->assertOk();
        $this->get('/'.$prefix.'/profil')->assertOk();
    }

    public function test_seluruh_route_get_terautentikasi_dialihkan_sebelum_binding_model(): void
    {
        $this->actingAs(User::factory()->create(['wajib_ganti_sandi' => true]));
        $jumlah = 0;
        foreach (Route::getRoutes() as $route) {
            if (! in_array('GET', $route->methods(), true) || ! in_array('auth', $route->gatherMiddleware(), true)
                || $route->getName() === 'profil.password.edit') {
                continue;
            }
            $url = '/'.preg_replace('/\{[^}]+\}/', '9999999', $route->uri());
            $this->get($url)->assertRedirect(route('profil.password.edit'));
            $jumlah++;
        }
        $this->assertGreaterThan(100, $jumlah);
    }

    public function test_flag_tidak_bisa_dimatikan_dari_form_profil_dan_logout_tetap_boleh(): void
    {
        $user = User::factory()->create(['wajib_ganti_sandi' => true]);
        $nama = $user->name;
        $this->actingAs($user)->put(route('profil.update'), ['name' => 'Nama lain', 'wajib_ganti_sandi' => false])
            ->assertRedirect(route('profil.password.edit'));
        $this->patch('/staf/profile/update', ['name' => 'Nama lain', 'wajib_ganti_sandi' => false])
            ->assertRedirect(route('profil.password.edit'));
        $this->delete(route('profil.foto.destroy'))->assertRedirect(route('profil.password.edit'));
        $this->assertSame($nama, $user->fresh()->name);
        $this->assertTrue($user->fresh()->wajib_ganti_sandi);
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_flag_mengabaikan_intended_dan_akun_nonaktif_tetap_ditolak(): void
    {
        $user = User::factory()->create(['wajib_ganti_sandi' => true]);
        $this->withSession(['url.intended' => route('dashboard')])->post('/login', [
            'username' => $user->username, 'password' => 'password',
        ])->assertRedirect(route('profil.password.edit'));
        $user->update(['status' => StatusUser::Nonaktif]);
        $this->actingAs($user->fresh());
        $this->get(route('profil.password.edit'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_pembuatan_oleh_admin_memaksa_ganti_sandi_meski_input_flag_false(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]))->post(route('pengguna.store'), [
            'name' => 'Admin Baru', 'username' => 'admin-baru', 'email' => 'admin-baru@test.local',
            'role' => 'admin', 'password' => 'sandi-sementara', 'password_confirmation' => 'sandi-sementara',
            'wajib_ganti_sandi' => false,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertTrue(User::where('username', 'admin-baru')->firstOrFail()->wajib_ganti_sandi);
    }

    public function test_akun_demo_factory_dan_default_database_tidak_diwajibkan_ganti_sandi(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->assertDatabaseCount('users', 16);
        $this->assertSame(0, User::where('wajib_ganti_sandi', true)->count());
        $this->assertFalse(User::factory()->create()->fresh()->wajib_ganti_sandi);
        DB::table('users')->insert([
            'name' => 'Akun tanpa flag', 'username' => 'tanpa-flag', 'email' => 'tanpa-flag@test.local',
            'password' => Hash::make('password'), 'role' => 'admin', 'status' => 'aktif',
        ]);
        $this->assertFalse(User::where('username', 'tanpa-flag')->firstOrFail()->wajib_ganti_sandi);
    }
}
