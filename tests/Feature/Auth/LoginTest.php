<?php

namespace Tests\Feature\Auth;

use App\Enums\StatusUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_login_bisa_diakses_tamu(): void
    {
        $this->get('/login')->assertOk()->assertViewIs('auth.login');
    }

    public function test_user_aktif_bisa_login(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('password'),
            'status' => StatusUser::Aktif,
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard'));
    }

    public function test_login_gagal_dengan_password_salah(): void
    {
        $user = User::factory()->create(['password' => bcrypt('password')]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'salah',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_login_gagal_dengan_username_salah_menampilkan_error_username(): void
    {
        $this->post('/login', [
            'username' => 'tidak_ada',
            'password' => 'salah',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_validasi_login_memerlukan_username_atau_email(): void
    {
        $this->post('/login', [
            'password' => 'password',
        ])->assertSessionHasErrors('username');
    }

    public function test_user_nonaktif_tidak_bisa_login(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('password'),
            'status' => StatusUser::Nonaktif,
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_user_bisa_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_dashboard_butuh_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_login_salah_menampilkan_tepat_satu_pesan(): void
    {
        $response = $this->from('/login')->post('/login', [
            'username' => 'tidak_ada',
            'password' => 'salah',
        ]);

        $response->assertRedirect('/login');

        $page = $this->get('/login');
        $page->assertOk();

        // Pesan error harus muncul di halaman login
        $errorMessage = 'Email, username, atau kata sandi salah.';
        $page->assertSee($errorMessage);

        // Menampilkan tepat SATU kali (tidak terduplikasi di bawah input)
        $content = $page->getContent();
        $this->assertSame(1, substr_count($content, $errorMessage));

        // Mempertahankan old('username')
        $page->assertSee('value="tidak_ada"', false);
    }

    public function test_form_errors_membuang_pesan_duplikat_dari_beberapa_field(): void
    {
        $pesan = 'Identitas login tidak valid.';
        $errors = (new ViewErrorBag)->put('default', new MessageBag([
            'username' => [$pesan], 'email' => [$pesan], 'password' => ['Kata sandi wajib diisi.'],
        ]));
        view()->share('errors', $errors);
        $page = view('auth.login')->render();
        $this->assertSame(1, substr_count($page, $pesan));
        $this->assertSame(1, substr_count($page, 'Kata sandi wajib diisi.'));
    }

    public function test_akun_yang_dinonaktifkan_keluar_dari_sesi_lama(): void
    {
        $user = User::factory()->create(['password' => bcrypt('password')]);
        $this->post('/login', ['username' => $user->username, 'password' => 'password'])->assertRedirect();
        $user->update(['status' => StatusUser::Nonaktif]);
        $this->app['auth']->forgetGuards();

        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_post_akun_nonaktif_tidak_mengubah_profil(): void
    {
        $user = User::factory()->create(['status' => StatusUser::Nonaktif]);
        $this->actingAs($user)->putJson(route('profil.update'), ['name' => 'Nama ilegal'])
            ->assertForbidden();
        $this->assertGuest();
        $this->assertNotSame('Nama ilegal', $user->fresh()->name);
    }

    public function test_halaman_awal_mengarahkan_tamu_ke_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }
}
