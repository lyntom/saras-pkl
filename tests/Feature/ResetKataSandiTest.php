<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ResetKataSandiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_reset_di_edit_mencabut_sesi_dan_target_bisa_login_ulang(): void
    {
        $admin = User::factory()->create(['role' => Role::Admin]);
        $target = User::factory()->create(['password' => 'sandi-lama-123']);
        $lain = User::factory()->create();
        $hashLama = $target->password;
        $tokenLama = $target->remember_token;
        foreach (['target-1' => $target, 'target-2' => $target, 'admin' => $admin, 'lain' => $lain] as $id => $user) {
            DB::table('sessions')->insert([
                'id' => $id, 'user_id' => $user->id, 'payload' => '', 'last_activity' => time(),
            ]);
        }

        $this->actingAs($admin)->patch(route('pengguna.reset-password', $target), [
            'admin_password' => 'password',
            'password' => 'sandi-baru-456', 'password_confirmation' => 'sandi-baru-456',
        ])->assertRedirect(route('pengguna.edit', $target))
            ->assertSessionHasNoErrors()->assertSessionHas('status');
        $pesan = session('status');
        $this->assertStringNotContainsString('sandi-baru-456', $pesan);
        $this->assertNotSame($hashLama, $target->fresh()->password);
        $this->assertTrue($target->fresh()->wajib_ganti_sandi);
        $this->assertTrue(Hash::check('sandi-baru-456', $target->fresh()->password));
        $this->assertFalse(Hash::check('sandi-lama-123', $target->fresh()->password));
        $this->assertNotSame($tokenLama, $target->fresh()->remember_token);
        $this->assertNotEmpty($target->fresh()->remember_token);
        $this->assertDatabaseMissing('sessions', ['user_id' => $target->id]);
        $this->assertDatabaseHas('sessions', ['id' => 'admin', 'user_id' => $admin->id]);
        $this->assertDatabaseHas('sessions', ['id' => 'lain', 'user_id' => $lain->id]);
        $this->withCookie(config('session.cookie'), session()->getId());
        $page = $this->get(route('pengguna.edit', $target))->assertOk();
        $this->assertSame(1, substr_count($page->getContent(), $pesan));
        $page->assertDontSee('sandi-baru-456');

        $this->post('/logout');
        $this->assertGuest();
        $this->post('/login', ['username' => $target->username, 'password' => 'sandi-baru-456'])
            ->assertRedirect(route('profil.password.edit'));
        $this->assertAuthenticatedAs($target);
    }

    public static function nonAdminProvider(): array
    {
        $roles = [];
        foreach (Role::cases() as $role) {
            if ($role !== Role::Admin) {
                $roles[$role->value] = [$role];
            }
        }

        return $roles;
    }

    #[DataProvider('nonAdminProvider')]
    public function test_non_admin_403_tanpa_mengubah_target(Role $role): void
    {
        $target = User::factory()->create();
        $hashLama = $target->password;
        $tokenLama = $target->remember_token;
        DB::table('sessions')->insert([
            'id' => 'target', 'user_id' => $target->id, 'payload' => '', 'last_activity' => time(),
        ]);
        $this->actingAs(User::factory()->create(['role' => $role]))
            ->patch(route('pengguna.reset-password', $target), [
                'password' => 'sandi-baru-456', 'password_confirmation' => 'sandi-baru-456',
            ])->assertForbidden();
        $this->assertSame($hashLama, $target->fresh()->password);
        $this->assertSame($tokenLama, $target->fresh()->remember_token);
        $this->assertDatabaseHas('sessions', ['id' => 'target']);
    }

    public function test_konfirmasi_salah_muncul_sekali_di_bagian_reset_dan_tidak_mencabut_sesi(): void
    {
        $target = User::factory()->create();
        $hashLama = $target->password;
        $tokenLama = $target->remember_token;
        DB::table('sessions')->insert([
            'id' => 'target', 'user_id' => $target->id, 'payload' => '', 'last_activity' => time(),
        ]);
        $this->actingAs(User::factory()->create(['role' => Role::Admin]))
            ->from(route('pengguna.edit', $target))
            ->patch(route('pengguna.reset-password', $target), [
                'admin_password' => 'password',
                'password' => 'sandi-baru-456', 'password_confirmation' => 'berbeda-789',
            ])->assertRedirect(route('pengguna.edit', $target))
            ->assertSessionHasErrorsIn('resetPassword', 'password');
        $pesan = session('errors')->getBag('resetPassword')->first('password');
        $this->assertCount(1, session('errors')->getBag('resetPassword')->all());
        $this->withCookie(config('session.cookie'), session()->getId());
        $page = $this->get(route('pengguna.edit', $target))->assertOk();
        $this->assertSame(1, substr_count($page->getContent(), $pesan));
        $dom = new DOMDocument;
        @$dom->loadHTML($page->getContent());
        $xpath = new DOMXPath($dom);
        $form = $xpath->query('//form[@action="'.route('pengguna.reset-password', $target).'"]')->item(0);
        $this->assertNotNull($form);
        $this->assertStringContainsString($pesan, $form->textContent);
        $page->assertDontSee('value="sandi-baru-456"', false)->assertDontSee('value="berbeda-789"', false);
        $this->assertSame($hashLama, $target->fresh()->password);
        $this->assertSame($tokenLama, $target->fresh()->remember_token);
        $this->assertDatabaseHas('sessions', ['id' => 'target']);
    }

    public static function sandiTidakValidProvider(): array
    {
        return [
            'kosong' => [[]],
            'konfirmasi kosong' => [['password' => 'sandi-baru-456']],
            'terlalu pendek' => [['password' => 'abc', 'password_confirmation' => 'abc']],
        ];
    }

    #[DataProvider('sandiTidakValidProvider')]
    public function test_reset_tidak_memiliki_sandi_default(array $data): void
    {
        $target = User::factory()->create();
        $hashLama = $target->password;
        $this->actingAs(User::factory()->create(['role' => Role::Admin]))
            ->patch(route('pengguna.reset-password', $target), $data + ['admin_password' => 'password'])
            ->assertSessionHasErrorsIn('resetPassword', 'password');
        $this->assertSame($hashLama, $target->fresh()->password);
    }

    public function test_reset_hanya_ada_di_edit_dengan_form_terpisah(): void
    {
        $target = User::factory()->create();
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        foreach ([route('pengguna.index'), route('pengguna.show', $target), '/admin/kelola-user', '/admin/kelola-user/detail/'.$target->id] as $url) {
            $this->get($url)->assertOk()->assertDontSee('Reset Password')
                ->assertDontSee(route('pengguna.reset-password', $target), false);
        }
        $page = $this->get(route('pengguna.edit', $target))->assertOk()->assertSee('Atur Ulang Kata Sandi');
        $data = $page->original->getData();
        foreach ([$page->getContent(), view('pengguna.edit', $data)->render()] as $html) {
            preg_match_all('~</?form\b[^>]*>~i', $html, $tags);
            $depth = 0;
            foreach ($tags[0] as $tag) {
                $depth += str_starts_with($tag, '</') ? -1 : 1;
                $this->assertContains($depth, [0, 1], 'Form tidak boleh bersarang.');
            }
            $this->assertSame(0, $depth);
            $dom = new DOMDocument;
            @$dom->loadHTML($html);
            $xpath = new DOMXPath($dom);
            $forms = $xpath->query('//form[@action="'.route('pengguna.reset-password', $target).'"]');
            $this->assertSame(1, $forms->length);
            $form = $forms->item(0);
            $this->assertSame(1, $xpath->query('.//input[@name="_token"]', $form)->length);
            $this->assertSame(1, $xpath->query('.//input[@name="_method" and @value="PATCH"]', $form)->length);
            foreach (['password', 'password_confirmation'] as $name) {
                $input = $xpath->query('.//input[@name="'.$name.'"]', $form)->item(0);
                $this->assertNotNull($input);
                $this->assertTrue($input->hasAttribute('required'));
                $this->assertSame('', $input->getAttribute('value'));
                $this->assertSame('new-password', $input->getAttribute('autocomplete'));
            }
            $adminInput = $xpath->query('.//input[@name="admin_password"]', $form)->item(0);
            $this->assertNotNull($adminInput);
            $this->assertSame('password', $adminInput->getAttribute('type'));
            $this->assertTrue($adminInput->hasAttribute('required'));
            $this->assertSame('current-password', $adminInput->getAttribute('autocomplete'));
            $this->assertSame(1, $xpath->query('.//button[@type="submit"]', $form)->length);
        }
    }

    public static function targetAdminProvider(): array
    {
        return ['diri sendiri' => [true], 'Admin lain' => [false]];
    }

    #[DataProvider('targetAdminProvider')]
    public function test_reset_akun_admin_ditolak_tanpa_mengubah_sandi_atau_sesi(bool $sendiri): void
    {
        $admin = User::factory()->create(['role' => Role::Admin]);
        $target = $sendiri ? $admin : User::factory()->create(['role' => Role::Admin]);
        $hash = $target->password;
        DB::table('sessions')->insert(['id' => 'admin-target', 'user_id' => $target->id, 'payload' => '', 'last_activity' => time()]);
        $this->actingAs($admin)->patch(route('pengguna.reset-password', $target), [
            'password' => 'sandi-baru-456', 'password_confirmation' => 'sandi-baru-456',
        ])->assertForbidden()->assertSee('Kata sandi akun Admin hanya dapat diubah');
        $this->assertAuthenticatedAs($admin);
        $this->assertSame($hash, $target->fresh()->password);
        $this->assertDatabaseHas('sessions', ['id' => 'admin-target']);
    }

    public function test_edit_admin_menyembunyikan_form_reset_di_tampilan_admin_dan_kanonis(): void
    {
        $admin = User::factory()->create(['role' => Role::Admin]);
        $this->actingAs($admin);
        foreach ([$admin, User::factory()->create(['role' => Role::Admin])] as $target) {
            $page = $this->get(route('pengguna.edit', $target))->assertOk();
            foreach ([$page->getContent(), view('pengguna.edit', $page->original->getData())->render()] as $html) {
                $this->assertStringNotContainsString('Atur Ulang Kata Sandi', $html);
                $this->assertStringNotContainsString(route('pengguna.reset-password', $target), $html);
                $this->assertStringContainsString('Profil sendiri atau console', $html);
            }
        }
    }

    public static function sandiAdminSalahProvider(): array
    {
        return ['kosong' => [''], 'salah' => ['sandi-admin-salah']];
    }

    #[DataProvider('sandiAdminSalahProvider')]
    public function test_sandi_admin_wajib_benar_dan_tidak_disimpan_di_old_input(string $sandiAdmin): void
    {
        $target = User::factory()->create();
        $hash = $target->password;
        DB::table('sessions')->insert(['id' => 'target', 'user_id' => $target->id, 'payload' => '', 'last_activity' => time()]);
        $this->actingAs(User::factory()->create(['role' => Role::Admin]))
            ->patch(route('pengguna.reset-password', $target), [
                'admin_password' => $sandiAdmin,
                'password' => 'sandi-baru-456', 'password_confirmation' => 'sandi-baru-456',
            ])->assertSessionHasErrorsIn('resetPassword', 'admin_password');
        $this->assertSame($hash, $target->fresh()->password);
        $this->assertDatabaseHas('sessions', ['id' => 'target']);
        foreach (['admin_password', 'password', 'password_confirmation'] as $field) {
            $this->assertArrayNotHasKey($field, session('_old_input', []));
        }
    }

    public function test_sandi_target_tidak_bisa_dipakai_sebagai_verifikasi_admin(): void
    {
        $target = User::factory()->create(['password' => 'sandi-target-123']);
        $hash = $target->password;
        $this->actingAs(User::factory()->create(['role' => Role::Admin, 'password' => 'sandi-admin-456']))
            ->patch(route('pengguna.reset-password', $target), [
                'admin_password' => 'sandi-target-123', 'password' => 'sandi-baru-789', 'password_confirmation' => 'sandi-baru-789',
            ])->assertSessionHasErrorsIn('resetPassword', 'admin_password');
        $this->assertSame($hash, $target->fresh()->password);
    }

    public function test_reset_ditolak_jika_target_menjadi_admin_setelah_validasi(): void
    {
        $target = User::factory()->create();
        $hash = $target->password;
        $manager = DB::getFacadeRoot();
        $connection = $manager->connection();
        $proxy = Mockery::mock($manager);
        $proxy->shouldReceive('transaction')->once()->andReturnUsing(function ($callback, $attempts = 1) use ($connection, $target) {
            $target->update(['role' => Role::Admin]);

            return $connection->transaction($callback, $attempts);
        });
        DB::swap($proxy);
        $this->actingAs(User::factory()->create(['role' => Role::Admin]))
            ->patch(route('pengguna.reset-password', $target), [
                'admin_password' => 'password', 'password' => 'sandi-baru-789', 'password_confirmation' => 'sandi-baru-789',
            ])->assertForbidden();
        $this->assertSame(Role::Admin, $target->fresh()->role);
        $this->assertSame($hash, $target->fresh()->password);
    }
}
