<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusUser;
use App\Models\Bidang;
use App\Models\Disposisi;
use App\Models\SubBagian;
use App\Models\SuratMasuk;
use App\Models\Undangan;
use App\Models\UndanganPeserta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Uji CRUD Akun Pegawai (PRD Modul 4.1) + reset password oleh Admin.
 *
 * Fokus:
 * - Admin (Gate kelola-akun) yang berhak mengelola akun.
 * - Arsiparis TIDAK BISA mengelola akun (ditolak 403 Forbidden).
 * - Password di-hash, reset password bekerja, dan dua penjaga hapus
 *   (akun sendiri & akun berarsip) menolak dengan pesan ramah.
 */
class PenggunaTest extends TestCase
{
    use RefreshDatabase;

    public function test_akun_dengan_riwayat_kehadiran_undangan_tidak_dihapus(): void
    {
        $pegawai = User::factory()->create(['role' => Role::Staf]);
        $undangan = Undangan::factory()->create(['surat_masuk_id' => null]);
        $peserta = UndanganPeserta::factory()->create([
            'undangan_id' => $undangan->id,
            'user_id' => $pegawai->id,
            'status_kehadiran' => 'menghadiri',
        ]);

        $this->actingAs($this->admin())->delete(route('pengguna.destroy', $pegawai))
            ->assertRedirect(route('pengguna.index'))->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $pegawai->id]);
        $this->assertDatabaseHas('undangan_pesertas', ['id' => $peserta->id, 'status_kehadiran' => 'menghadiri']);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => Role::Admin]);
    }

    private function arsiparis(): User
    {
        return User::factory()->create(['role' => Role::Arsiparis]);
    }

    public function test_admin_bisa_lihat_daftar_pengguna(): void
    {
        User::factory()->count(3)->create();

        $this->actingAs($this->admin())
            ->get(route('pengguna.index'))
            ->assertOk()
            ->assertViewIs(view()->exists('admin.kelola-user') ? 'admin.kelola-user' : 'pengguna.index');
    }

    public function test_admin_bisa_buka_halaman_tambah_pengguna(): void
    {
        $this->actingAs($this->admin())
            ->get(route('pengguna.create'))
            ->assertOk();
    }

    public function test_admin_bisa_buka_halaman_edit_pengguna(): void
    {
        $target = User::factory()->create();

        $this->actingAs($this->admin())
            ->get(route('pengguna.edit', $target))
            ->assertOk();
    }

    public function test_arsiparis_ditolak_mengelola_akun_403(): void
    {
        // Arsiparis dilarang mengelola akun
        $this->actingAs($this->arsiparis())
            ->get(route('pengguna.index'))
            ->assertForbidden();

        $this->actingAs($this->arsiparis())
            ->get('/admin/kelola-user')
            ->assertForbidden();
    }

    public function test_non_admin_ditolak_403(): void
    {
        $staf = User::factory()->create(['role' => Role::Staf]);

        $this->actingAs($staf)
            ->get(route('pengguna.index'))
            ->assertForbidden();
    }

    public function test_admin_bisa_membuat_akun_pegawai(): void
    {
        Bidang::factory()->create(['nama_bidang' => 'Sekretariat']);
        $response = $this->actingAs($this->admin())->post(route('pengguna.store'), ['username' => 'pegawai_uji',
            'name' => 'Budi Santoso',
            'email' => 'budi@disperkim.test',
            'password' => 'rahasia-kuat-123',
            'password_confirmation' => 'rahasia-kuat-123',
            'role' => Role::Sekretaris->value,
            'jabatan_lengkap' => 'Sekretaris Dinas',
            'status' => StatusUser::Aktif->value,
        ]);

        $response->assertRedirect(route('pengguna.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'budi@disperkim.test',
            'role' => Role::Sekretaris->value,
            'status' => StatusUser::Aktif->value,
        ]);

        // Password harus di-hash, tidak disimpan polos.
        $budi = User::where('email', 'budi@disperkim.test')->first();
        $this->assertNotSame('rahasia-kuat-123', $budi->password);
        $this->assertTrue(Hash::check('rahasia-kuat-123', $budi->password));
    }

    public function test_email_wajib_unik(): void
    {
        User::factory()->create(['email' => 'ada@disperkim.test']);

        $this->actingAs($this->admin())
            ->post(route('pengguna.store'), ['username' => 'pegawai_uji',
                'name' => 'Duplikat',
                'email' => 'ada@disperkim.test',
                'password' => 'rahasia-kuat-123',
                'password_confirmation' => 'rahasia-kuat-123',
                'role' => Role::Staf->value,
                'status' => StatusUser::Aktif->value,
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_password_wajib_konfirmasi_cocok(): void
    {
        $this->actingAs($this->admin())
            ->post(route('pengguna.store'), ['username' => 'pegawai_uji',
                'name' => 'Salah Konfirmasi',
                'email' => 'salah@disperkim.test',
                'password' => 'rahasia-kuat-123',
                'password_confirmation' => 'beda-456',
                'role' => Role::Staf->value,
                'status' => StatusUser::Aktif->value,
            ])
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'salah@disperkim.test']);
    }

    public function test_admin_bisa_memperbarui_data_akun(): void
    {
        $bidang = Bidang::factory()->create(['nama_bidang' => 'Perumahan']);
        $pegawai = User::factory()->create([
            'name' => 'Nama Lama',
            'role' => Role::Staf,
            'status' => StatusUser::Aktif,
        ]);

        $this->actingAs($this->admin())
            ->put(route('pengguna.update', $pegawai), ['username' => 'pegawai_uji',
                'name' => 'Nama Baru',
                'email' => $pegawai->email,
                'role' => Role::KepalaBidang->value,
                'bidang_id' => $bidang->id,
                'status' => StatusUser::Nonaktif->value,
            ])
            ->assertRedirect(route('pengguna.index'));

        $segar = $pegawai->fresh();
        $this->assertSame('Nama Baru', $segar->name);
        $this->assertSame(Role::KepalaBidang, $segar->role);
        $this->assertSame(StatusUser::Nonaktif, $segar->status);
    }

    public function test_update_tidak_mengubah_password(): void
    {
        $bidang = Bidang::factory()->create();
        $pegawai = User::factory()->create([
            'password' => Hash::make('sandi-asli-123'),
        ]);

        $this->actingAs($this->admin())
            ->put(route('pengguna.update', $pegawai), ['username' => 'pegawai_uji',
                'name' => $pegawai->name,
                'email' => $pegawai->email,
                'role' => $pegawai->role->value,
                'bidang_id' => $bidang->id,
                'status' => $pegawai->status->value,
            ])
            ->assertRedirect(route('pengguna.index'));

        // Password lama tetap berlaku — update data tak menyentuh sandi.
        $this->assertTrue(Hash::check('sandi-asli-123', $pegawai->fresh()->password));
    }

    public function test_admin_bisa_reset_password_pegawai(): void
    {
        $pegawai = User::factory()->create([
            'password' => Hash::make('sandi-lama-123'),
        ]);

        $this->actingAs($this->admin())
            ->patch(route('pengguna.reset-password', $pegawai), [
                'admin_password' => 'password',
                'password' => 'sandi-baru-456',
                'password_confirmation' => 'sandi-baru-456',
            ])
            ->assertRedirect(route('pengguna.edit', $pegawai));

        $segar = $pegawai->fresh();
        $this->assertTrue(Hash::check('sandi-baru-456', $segar->password));
        $this->assertFalse(Hash::check('sandi-lama-123', $segar->password));
    }

    public function test_reset_password_wajib_konfirmasi_cocok(): void
    {
        $pegawai = User::factory()->create();

        $this->actingAs($this->admin())
            ->patch(route('pengguna.reset-password', $pegawai), [
                'admin_password' => 'password',
                'password' => 'sandi-baru-456',
                'password_confirmation' => 'salah-789',
            ])
            ->assertSessionHasErrorsIn('resetPassword', 'password');
    }

    public function test_admin_bisa_menghapus_akun_tanpa_jejak_arsip(): void
    {
        $pegawai = User::factory()->create();

        $this->actingAs($this->admin())
            ->delete(route('pengguna.destroy', $pegawai))
            ->assertRedirect(route('pengguna.index'));

        $this->assertDatabaseMissing('users', ['id' => $pegawai->id]);
    }

    public function test_tidak_bisa_menghapus_akun_sendiri(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->delete(route('pengguna.destroy', $admin))
            ->assertRedirect(route('pengguna.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_tidak_bisa_menghapus_akun_yang_punya_jejak_arsip(): void
    {
        // Pegawai yang pernah mencatat surat — dilindungi restrictOnDelete.
        $pegawai = User::factory()->create();
        SuratMasuk::factory()->create(['dicatat_oleh' => $pegawai->id]);

        $this->actingAs($this->admin())
            ->delete(route('pengguna.destroy', $pegawai))
            ->assertRedirect(route('pengguna.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $pegawai->id]);
    }

    public function test_akun_dengan_jejak_disposisi_juga_dilindungi(): void
    {
        // Pegawai penerima disposisi — disposisiDiterima() tidak kosong.
        $surat = SuratMasuk::factory()->create();
        $disposisi = Disposisi::factory()->create(['surat_masuk_id' => $surat->id]);
        $penerima = User::find($disposisi->kepada_user_id);

        $this->actingAs($this->admin())
            ->delete(route('pengguna.destroy', $penerima))
            ->assertRedirect(route('pengguna.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $penerima->id]);
    }

    public function test_non_admin_tidak_bisa_membuat_akun(): void
    {
        $kadis = User::factory()->create(['role' => Role::KepalaDinas]);

        $this->actingAs($kadis)
            ->post(route('pengguna.store'), ['username' => 'pegawai_uji',
                'name' => 'Ilegal',
                'email' => 'ilegal@disperkim.test',
                'password' => 'rahasia-kuat-123',
                'password_confirmation' => 'rahasia-kuat-123',
                'role' => Role::Staf->value,
                'status' => StatusUser::Aktif->value,
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'ilegal@disperkim.test']);
    }

    public function test_admin_bisa_membuat_user_dengan_sub_bagian_yang_sesuai_bidang(): void
    {
        $sekretariat = Bidang::factory()->create(['nama_bidang' => 'Sekretariat']);
        $subBagian = SubBagian::create([
            'bidang_id' => $sekretariat->id,
            'nama_sub_bagian' => 'Umum dan Kepegawaian',
        ]);

        $this->actingAs($this->admin())->post(route('pengguna.store'), ['username' => 'pegawai_uji',
            'name' => 'Staf Sekretariat',
            'email' => 'sekre.staf@disperkim.test',
            'password' => 'rahasia-kuat-123',
            'password_confirmation' => 'rahasia-kuat-123',
            'role' => Role::Staf->value,
            'bidang_id' => $sekretariat->id,
            'sub_bagian_id' => $subBagian->id,
            'status' => StatusUser::Aktif->value,
        ])->assertRedirect(route('pengguna.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'sekre.staf@disperkim.test',
            'bidang_id' => $sekretariat->id,
            'sub_bagian_id' => $subBagian->id,
        ]);
    }

    public function test_validasi_menolak_sub_bagian_yang_bukan_milik_bidang_terpilih(): void
    {
        $bidangA = Bidang::factory()->create(['nama_bidang' => 'Kawasan Permukiman']);
        $bidangB = Bidang::factory()->create(['nama_bidang' => 'Sekretariat']);
        $subBagianB = SubBagian::create([
            'bidang_id' => $bidangB->id,
            'nama_sub_bagian' => 'Perencanaan Program dan Keuangan',
        ]);

        $this->actingAs($this->admin())->post(route('pengguna.store'), ['username' => 'pegawai_uji',
            'name' => 'User Salah Sub Bagian',
            'email' => 'salah.sub@disperkim.test',
            'password' => 'rahasia-kuat-123',
            'password_confirmation' => 'rahasia-kuat-123',
            'role' => Role::Staf->value,
            'bidang_id' => $bidangA->id,
            'sub_bagian_id' => $subBagianB->id,
            'status' => StatusUser::Aktif->value,
        ])->assertSessionHasErrors('sub_bagian_id');
    }

    public function test_validasi_menolak_sub_bagian_jika_bidang_tidak_dipilih(): void
    {
        $bidang = Bidang::factory()->create();
        $subBagian = SubBagian::create([
            'bidang_id' => $bidang->id,
            'nama_sub_bagian' => 'Sub Bagian Tes',
        ]);

        $this->actingAs($this->admin())->post(route('pengguna.store'), ['username' => 'pegawai_uji',
            'name' => 'User Tanpa Bidang',
            'email' => 'tanpa.bidang@disperkim.test',
            'password' => 'rahasia-kuat-123',
            'password_confirmation' => 'rahasia-kuat-123',
            'role' => Role::Staf->value,
            'bidang_id' => null,
            'sub_bagian_id' => $subBagian->id,
            'status' => StatusUser::Aktif->value,
        ])->assertSessionHasErrors('sub_bagian_id');
    }

    public function test_update_user_menolak_sub_bagian_yang_tidak_sesuai_bidang(): void
    {
        $bidangA = Bidang::factory()->create(['nama_bidang' => 'Perumahan']);
        $bidangB = Bidang::factory()->create(['nama_bidang' => 'Sekretariat']);
        $subBagianB = SubBagian::create([
            'bidang_id' => $bidangB->id,
            'nama_sub_bagian' => 'Umum',
        ]);

        $user = User::factory()->create(['bidang_id' => $bidangA->id]);

        $this->actingAs($this->admin())->put(route('pengguna.update', $user), ['username' => 'pegawai_uji',
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'bidang_id' => $bidangA->id,
            'sub_bagian_id' => $subBagianB->id,
            'status' => StatusUser::Aktif->value,
        ])->assertSessionHasErrors('sub_bagian_id');
    }

    public function test_pencarian_pengguna_mencakup_username(): void
    {
        $pegawai = User::factory()->create(['username' => 'username_unik_uji']);

        $this->actingAs(User::factory()->create(['role' => Role::Admin]))
            ->get(route('pengguna.index', ['q' => $pegawai->username]))
            ->assertOk()->assertViewHas('penggunas', fn ($users) => $users->contains('id', $pegawai->id));
    }
}
