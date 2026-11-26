<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UsernameTest extends TestCase
{
    use RefreshDatabase;

    public static function modeProvider(): array
    {
        return ['tambah' => [false], 'edit' => [true]];
    }

    private function simpan(bool $edit, mixed $username)
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        $target = $edit ? User::factory()->create(['username' => 'pegawai.lama']) : null;
        $data = [
            'name' => 'Pegawai Uji', 'email' => $target?->email ?? 'pegawai@test.local',
            'role' => 'admin', 'status' => 'aktif', 'username' => $username,
            'password' => 'password123', 'password_confirmation' => 'password123',
        ];

        return $edit
            ? $this->put(route('pengguna.update', $target), $data)
            : $this->post(route('pengguna.store'), $data);
    }

    #[DataProvider('modeProvider')]
    public function test_username_disimpan_dalam_huruf_kecil(bool $edit): void
    {
        $this->simpan($edit, 'Pegawai.Uji-01')->assertSessionHasNoErrors()->assertRedirect(route('pengguna.index'));
        $this->assertDatabaseHas('users', ['username' => 'pegawai.uji-01']);
    }

    public static function invalidProvider(): array
    {
        $cases = [];
        foreach ([false, true] as $edit) {
            foreach ([null, 'ab', str_repeat('a', 31), 'nama pegawai', 'nama@pegawai', 'nama+pegawai', ['pegawai']] as $index => $username) {
                $cases[($edit ? 'edit' : 'tambah').$index] = [$edit, $username];
            }
        }

        return $cases;
    }

    #[DataProvider('invalidProvider')]
    public function test_username_wajib_dan_format_dibatasi(bool $edit, mixed $username): void
    {
        $this->simpan($edit, $username)->assertSessionHasErrors('username');
    }

    #[DataProvider('modeProvider')]
    public function test_username_unik_setelah_normalisasi(bool $edit): void
    {
        User::factory()->create(['username' => 'sudah.ada']);
        $this->simpan($edit, 'SUDAH.ADA')->assertSessionHasErrors('username');
    }

    public function test_edit_boleh_memakai_username_sendiri(): void
    {
        $this->simpan(true, 'pegawai.lama')->assertSessionHasNoErrors()->assertRedirect(route('pengguna.index'));
    }

    public function test_login_memakai_kolom_username_atau_email_sesuai_tanda_at(): void
    {
        $user = User::factory()->create(['username' => 'akun.utama', 'email' => 'awalan@example.com']);
        foreach (['AKUN.UTAMA', 'AWALAN@EXAMPLE.COM'] as $login) {
            $this->post('/login', ['username' => $login, 'password' => 'password'])->assertSessionHasNoErrors();
            $this->assertAuthenticatedAs($user);
            $this->post('/logout');
        }

        // Awalan email bukan alias login otomatis.
        $this->post('/login', ['username' => 'awalan', 'password' => 'password'])->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_login_username_tidak_memilih_user_dengan_awalan_email_yang_sama(): void
    {
        User::factory()->create(['username' => 'pemilik.email', 'email' => 'akun@example.com']);
        $user = User::factory()->create(['username' => 'akun', 'email' => 'lain@example.com']);
        $this->post('/login', ['username' => 'akun', 'password' => 'password'])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);
    }

    public function test_seeder_mempertahankan_username_login_lama(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(16, User::count());
        foreach (User::all() as $user) {
            $expected = str_replace(['sekretaris', '.'], ['sekre', '-'], explode('@', $user->email)[0]);
            $this->assertSame($expected, $user->username);
            $this->post('/login', ['username' => $expected, 'password' => 'password'])->assertSessionHasNoErrors();
            $this->assertAuthenticatedAs($user);
            $this->post('/logout');
        }
    }

    public function test_profil_menampilkan_username_tersimpan_dan_tidak_bisa_mengubahnya(): void
    {
        $user = User::factory()->create(['username' => 'username.tetap', 'email' => 'berbeda@example.com']);
        $page = $this->actingAs($user)->get(route('profil.edit'))->assertOk();
        $dom = new DOMDocument;
        @$dom->loadHTML($page->getContent());
        $this->assertCount(1, (new DOMXPath($dom))->query('//input[@value="username.tetap"][@readonly][@disabled]'));
        $this->put(route('profil.update'), ['name' => $user->name, 'username' => 'diubah'])->assertSessionHasNoErrors();
        $this->assertSame('username.tetap', $user->fresh()->username);
    }
}
