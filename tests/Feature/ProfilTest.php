<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Uji Profil mandiri (PRD Modul 4.1).
 *
 * Fokus: setiap user yang login bisa menyunting DATA DIRINYA sendiri (nama,
 * NIP, no. WA, foto) dan mengganti sandinya sendiri (wajib sandi lama). Data
 * kepegawaian (role/bidang/status) tidak boleh diubah lewat jalur ini.
 */
class ProfilTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_login_bisa_membuka_halaman_profil(): void
    {
        $user = User::factory()->create();

        $expectedView = view()->exists($user->viewPrefix().'.profil') ? $user->viewPrefix().'.profil' : (view()->exists($user->viewPrefix().'.profile') ? $user->viewPrefix().'.profile' : 'profil.edit');
        $this->actingAs($user)
            ->get(route('profil.edit'))
            ->assertOk()
            ->assertViewIs($expectedView)
            ->assertSee('Nama Lengkap')
            ->assertSee('Username (untuk login)');
    }

    public function test_user_model_memiliki_aksesor_username(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@disperkim.samarindakota.go.id',
        ]);

        $this->assertNotEmpty($user->username);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('profil.edit'))->assertRedirect(route('login'));
    }

    public function test_halaman_profil_memiliki_x_show_changed_pada_tombol_simpan(): void
    {
        $user = User::factory()->create(['role' => Role::Admin]);

        $response = $this->actingAs($user)->get(route('profil.edit'));

        $response->assertOk();
        $response->assertSee('x-show="changed"', false);
        $response->assertSee('Simpan Perubahan');
        $response->assertSee('Simpan Password');
    }

    public function test_user_bisa_memperbarui_data_diri(): void
    {
        $user = User::factory()->create([
            'name' => 'Nama Lama',
            'no_whatsapp' => '0810000',
        ]);

        $this->actingAs($user)
            ->put(route('profil.update'), [
                'name' => 'Nama Baru',
                'nip' => '199001012020121001',
                'no_whatsapp' => '081234567890',
            ])
            ->assertRedirect(route('profil.edit'));

        $segar = $user->fresh();
        $this->assertSame('Nama Baru', $segar->name);
        $this->assertSame('199001012020121001', $segar->nip);
        $this->assertSame('6281234567890', $segar->no_whatsapp);
    }

    public function test_update_profil_tidak_bisa_mengubah_role_atau_status(): void
    {
        $user = User::factory()->create([
            'role' => Role::Staf,
            'status' => StatusUser::Aktif,
        ]);

        // Kirim field terlarang; harus diabaikan (tidak ada di validated()).
        $this->actingAs($user)
            ->put(route('profil.update'), [
                'name' => $user->name,
                'role' => Role::Arsiparis->value,
                'status' => StatusUser::Nonaktif->value,
            ])
            ->assertRedirect(route('profil.edit'));

        $segar = $user->fresh();
        $this->assertSame(Role::Staf, $segar->role);
        $this->assertSame(StatusUser::Aktif, $segar->status);
    }

    public function test_nama_wajib_diisi(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('profil.update'), ['name' => ''])
            ->assertSessionHasErrors('name');
    }

    public function test_user_bisa_mengunggah_foto_profil(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['foto_profil' => null]);

        $this->actingAs($user)
            ->put(route('profil.update'), [
                'name' => $user->name,
                'foto_profil' => UploadedFile::fake()->image('avatar.jpg'),
            ])
            ->assertRedirect(route('profil.edit'));

        $segar = $user->fresh();
        $this->assertNotNull($segar->foto_profil);
        Storage::disk('public')->assertExists($segar->foto_profil);
    }

    public function test_mengganti_foto_menghapus_foto_lama(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        // Unggah pertama.
        $this->actingAs($user)->put(route('profil.update'), [
            'name' => $user->name,
            'foto_profil' => UploadedFile::fake()->image('lama.jpg'),
        ]);
        $fotoLama = $user->fresh()->foto_profil;

        // Unggah kedua → foto lama harus terhapus.
        $this->actingAs($user)->put(route('profil.update'), [
            'name' => $user->name,
            'foto_profil' => UploadedFile::fake()->image('baru.jpg'),
        ]);
        $fotoBaru = $user->fresh()->foto_profil;

        $this->assertNotSame($fotoLama, $fotoBaru);
        Storage::disk('public')->assertMissing($fotoLama);
        Storage::disk('public')->assertExists($fotoBaru);
    }

    public function test_foto_profil_menolak_file_non_gambar(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('profil.update'), [
                'name' => $user->name,
                'foto_profil' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('foto_profil');
    }

    public function test_user_bisa_mengunggah_foto_profil_lewat_route_foto(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['foto_profil' => null]);

        $this->actingAs($user)
            ->post(route('profil.foto.update'), [
                'foto_profil' => UploadedFile::fake()->image('avatar.jpg'),
            ])
            ->assertRedirect(route('profil.edit'))
            ->assertSessionHas('status', 'Foto profil berhasil diperbarui.');

        $segar = $user->fresh();
        $this->assertNotNull($segar->foto_profil);
        Storage::disk('public')->assertExists($segar->foto_profil);
    }

    public function test_mengganti_foto_lewat_route_foto_menghapus_foto_lama(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('profil.foto.update'), [
            'foto_profil' => UploadedFile::fake()->image('lama.jpg'),
        ]);
        $fotoLama = $user->fresh()->foto_profil;

        $this->actingAs($user)->post(route('profil.foto.update'), [
            'foto_profil' => UploadedFile::fake()->image('baru.jpg'),
        ]);
        $fotoBaru = $user->fresh()->foto_profil;

        $this->assertNotSame($fotoLama, $fotoBaru);
        Storage::disk('public')->assertMissing($fotoLama);
        Storage::disk('public')->assertExists($fotoBaru);
    }

    public function test_route_foto_menolak_file_non_gambar(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('profil.foto.update'), [
                'foto_profil' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('foto_profil');
    }

    public function test_user_bisa_menghapus_foto_profil(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('profil.foto.update'), [
            'foto_profil' => UploadedFile::fake()->image('avatar.jpg'),
        ]);
        $foto = $user->fresh()->foto_profil;
        Storage::disk('public')->assertExists($foto);

        $this->actingAs($user)
            ->delete(route('profil.foto.destroy'))
            ->assertRedirect(route('profil.edit'))
            ->assertSessionHas('status', 'Foto profil berhasil dihapus.');

        $this->assertNull($user->fresh()->foto_profil);
        Storage::disk('public')->assertMissing($foto);
    }

    public function test_user_bisa_mengganti_kata_sandi_dengan_sandi_lama_benar(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('sandi-lama-123'),
        ]);

        $this->actingAs($user)
            ->put(route('profil.password'), [
                'current_password' => 'sandi-lama-123',
                'password' => 'sandi-baru-456',
                'password_confirmation' => 'sandi-baru-456',
            ])
            ->assertRedirect(route('profil.edit'));

        $segar = $user->fresh();
        $this->assertTrue(Hash::check('sandi-baru-456', $segar->password));
        $this->assertFalse(Hash::check('sandi-lama-123', $segar->password));
    }

    public function test_ganti_sandi_gagal_bila_sandi_lama_salah(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('sandi-lama-123'),
        ]);

        $this->actingAs($user)
            ->put(route('profil.password'), [
                'current_password' => 'salah-000',
                'password' => 'sandi-baru-456',
                'password_confirmation' => 'sandi-baru-456',
            ])
            ->assertSessionHasErrors('current_password');

        // Sandi lama tetap berlaku.
        $this->assertTrue(Hash::check('sandi-lama-123', $user->fresh()->password));
    }

    public function test_ganti_sandi_wajib_konfirmasi_cocok(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('sandi-lama-123'),
        ]);

        $this->actingAs($user)
            ->put(route('profil.password'), [
                'current_password' => 'sandi-lama-123',
                'password' => 'sandi-baru-456',
                'password_confirmation' => 'beda-789',
            ])
            ->assertSessionHasErrors('password');
    }
}
