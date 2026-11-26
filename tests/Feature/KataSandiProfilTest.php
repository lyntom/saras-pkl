<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class KataSandiProfilTest extends TestCase
{
    use RefreshDatabase;

    public static function peranProvider(): array
    {
        $peran = [];
        foreach (Role::cases() as $role) {
            $peran[$role->value] = [$role, 'definitif'];
            if ($role->mendukungStatusJabatan()) {
                foreach (['plt', 'plh'] as $status) {
                    $peran[$status.'-'.$role->value] = [$role, $status];
                }
            }
        }

        return $peran;
    }

    #[DataProvider('peranProvider')]
    public function test_login_ganti_sandi_dan_login_ulang_per_role(Role $role, string $status): void
    {
        $user = User::factory()->create([
            'role' => $role, 'status_jabatan' => $status, 'password' => 'sandi-lama-123',
        ]);
        $hashLama = $user->password;
        $this->post('/login', ['username' => $user->username, 'password' => 'sandi-lama-123'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->withCookie(config('session.cookie'), session()->getId());

        $this->put('/profil/kata-sandi', [
            'current_password' => 'sandi-lama-123',
            'password' => 'sandi-baru-456',
            'password_confirmation' => 'sandi-baru-456',
        ])->assertRedirect(route('profil.edit'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Kata sandi berhasil diubah.');

        $this->assertNotSame($hashLama, $user->fresh()->password);
        $this->assertTrue(Hash::check('sandi-baru-456', $user->fresh()->password));
        $this->assertFalse(Hash::check('sandi-lama-123', $user->fresh()->password));
        $page = $this->get('/profil')->assertOk();
        $this->assertSame(1, substr_count($page->getContent(), 'Kata sandi berhasil diubah.'));

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->post('/login', ['username' => $user->username, 'password' => 'sandi-baru-456'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    #[DataProvider('peranProvider')]
    public function test_sandi_lama_salah_muncul_tepat_satu_kali_per_role(Role $role, string $status): void
    {
        $user = User::factory()->create([
            'role' => $role, 'status_jabatan' => $status, 'password' => 'sandi-lama-123',
        ]);
        $this->post('/login', ['username' => $user->username, 'password' => 'sandi-lama-123']);
        $this->withCookie(config('session.cookie'), session()->getId());
        $hashLama = $user->password;

        $this->from('/profil')->put('/profil/kata-sandi', [
            'current_password' => 'sandi-salah-000',
            'password' => 'sandi-baru-456',
            'password_confirmation' => 'sandi-baru-456',
        ])->assertRedirect('/profil')->assertSessionHasErrors(['current_password' => 'Kata sandi saat ini salah.']);

        $this->assertCount(1, session('errors')->all());
        $page = $this->get('/profil')->assertOk();
        $this->assertSame(1, substr_count($page->getContent(), 'Kata sandi saat ini salah.'));
        $this->assertSame($hashLama, $user->fresh()->password);
        $page->assertDontSee('value="sandi-salah-000"', false)
            ->assertDontSee('value="sandi-baru-456"', false);
    }

    #[DataProvider('peranProvider')]
    public function test_form_profil_per_role_dan_canonical_memiliki_input_dan_scope_tombol(Role $role, string $status): void
    {
        $user = User::factory()->create(['role' => $role, 'status_jabatan' => $status]);
        $page = $this->actingAs($user)->get('/profil')->assertOk();
        foreach ([$page->getContent(), view('profil.edit', ['pengguna' => $user])->render()] as $html) {
            $dom = new DOMDocument;
            @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
            $xpath = new DOMXPath($dom);
            $form = $xpath->query('//form[@action="'.route('profil.password').'"]')->item(0);
            $this->assertNotNull($form);
            $this->assertSame('POST', strtoupper($form->getAttribute('method')));
            $this->assertSame(1, $xpath->query('.//input[@name="_token"]', $form)->length);
            $this->assertSame(1, $xpath->query('.//input[@name="_method" and @value="PUT"]', $form)->length);
            foreach (['current_password', 'password', 'password_confirmation'] as $name) {
                $input = $xpath->query('.//input[@name="'.$name.'"]', $form)->item(0);
                $this->assertNotNull($input, $name);
                $this->assertTrue($input->hasAttribute('required'));
                $this->assertSame('', $input->getAttribute('value'));
                $this->assertSame(1, $xpath->query('ancestor::div[@x-data="{ show: false }"]', $input)->length);
            }
            $this->assertSame('{ changed: false }', $form->getAttribute('x-data'));
            $button = $xpath->query('.//button[@type="submit"]', $form)->item(0);
            $this->assertSame('changed', $button->getAttribute('x-show'));
            $this->assertSame('Simpan Password', trim($button->textContent));
            $this->assertSame($form, $xpath->query('ancestor::*[@x-data][1]', $button)->item(0));
        }
    }

    public function test_password_input_meneruskan_nama_dan_event_ke_input(): void
    {
        $html = Blade::render(
            '<x-password-input name="current_password" @input="changed = true" :show-error="false" />'
        );
        $this->assertStringContainsString('name="current_password"', $html);
        $this->assertMatchesRegularExpression('/<input\b[^>]*@input="changed = true"/s', $html);
        $this->assertStringNotContainsString('@input.stop', $html);
    }
}
