<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Jobs\KirimNotifikasiWa;
use App\Models\Undangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class UndanganMandiriTest extends TestCase
{
    use RefreshDatabase;

    // ---------- Helpers ----------

    private function arsiparis(): User
    {
        return User::factory()->create(['role' => Role::Arsiparis]);
    }

    private function kadis(): User
    {
        return User::factory()->create(['role' => Role::KepalaDinas]);
    }

    /**
     * Payload detail agenda undangan offline yang valid.
     *
     * @return array<string, mixed>
     */
    private function payloadValid(User $kadis): array
    {
        return [
            'nama_acara' => 'Rapat Koordinasi Bulanan',
            'tanggal_pelaksanaan' => now('Asia/Makassar')->addDay()->toDateString(),
            'waktu_mulai' => '09:00',
            'tempat_acara' => 'Aula Disperkim',
            'jenis_pelaksanaan' => 'offline',
            'diteruskan_ke' => $kadis->id,
        ];
    }

    // ---------- Arsiparis menyimpan undangan mandiri ----------

    public function test_arsiparis_simpan_undangan_mandiri_berhasil(): void
    {
        $arsiparis = $this->arsiparis();
        $kadis = $this->kadis();

        $response = $this->actingAs($arsiparis)
            ->post(route('undangan.store-mandiri'), $this->payloadValid($kadis));

        $response->assertRedirect();
        $response->assertSessionHas('status');

        // Hanya undangan yang terbentuk, tanpa surat masuk.
        $this->assertDatabaseCount('surat_masuks', 0);
        $this->assertDatabaseCount('undangans', 1);
        $this->assertDatabaseHas('undangans', [
            'surat_masuk_id' => null,
            'nama_acara' => 'Rapat Koordinasi Bulanan',
            'jenis_pelaksanaan' => 'offline',
        ]);

        $undangan = Undangan::first();
        $this->assertNull($undangan->surat_masuk_id);

        // Kadis tujuan otomatis menjadi peserta awal.
        $this->assertSame($kadis->id, (int) $undangan->diteruskan_ke);
        $this->assertDatabaseCount('undangan_pesertas', 1);
        $this->assertDatabaseHas('undangan_pesertas', ['user_id' => $kadis->id, 'status_kehadiran' => 'menunggu_konfirmasi']);
    }

    public function test_undangan_mandiri_mengirim_satu_notifikasi_undangan_tanpa_surat_masuk(): void
    {
        Bus::fake([KirimNotifikasiWa::class]);

        $arsiparis = $this->arsiparis();
        $p = $this->kadis();

        $this->actingAs($arsiparis)
            ->post(route('undangan.store-mandiri'), $this->payloadValid($p));

        Bus::assertDispatched(KirimNotifikasiWa::class, 1);
        $this->assertDatabaseCount('surat_masuks', 0);
    }

    // ---------- Kategori surat masuk dipaksa umum ----------

    public function test_kategori_undangan_dipaksa_umum_di_form_surat_masuk(): void
    {
        $arsiparis = $this->arsiparis();
        $kadis = $this->kadis();

        $response = $this->actingAs($arsiparis)
            ->post(route('surat-masuk.store'), [
                'nomor_surat_asal' => 'SM-001/2026',
                'tanggal_surat' => '2026-11-01',
                'tanggal_diterima' => '2026-11-02',
                'asal_instansi' => 'Dinas Kesehatan',
                'perihal' => 'Undangan via surat masuk',
                'kategori' => 'undangan',
                'diteruskan_ke' => $kadis->id,
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('surat_masuks', ['nomor_surat_asal' => 'SM-001/2026', 'kategori' => 'umum']);
        $this->assertDatabaseCount('undangans', 0);
    }

    // ---------- Validasi gagal tidak menyisakan data ----------

    public function test_validasi_gagal_tidak_menyisakan_data(): void
    {
        $arsiparis = $this->arsiparis();

        $response = $this->actingAs($arsiparis)
            ->post(route('undangan.store-mandiri'), [
                'nama_acara' => '',
                'tanggal_pelaksanaan' => '',
                // Detail agenda dan tujuan sengaja tidak lengkap.
            ]);

        $response->assertSessionHasErrors([
            'nama_acara',
            'tanggal_pelaksanaan',
            'waktu_mulai',
            'tempat_acara',
            'jenis_pelaksanaan',
            'diteruskan_ke',
        ]);

        $this->assertDatabaseCount('surat_masuks', 0);
        $this->assertDatabaseCount('undangans', 0);
        $this->assertDatabaseCount('undangan_pesertas', 0);
    }

    // ---------- User tanpa can:kelola-surat mendapat 403 ----------

    public function test_user_tanpa_kelola_surat_ditolak_403_get(): void
    {
        $kadis = $this->kadis();

        $this->actingAs($kadis)
            ->get(route('undangan.create-mandiri'))
            ->assertForbidden();
    }

    public function test_user_tanpa_kelola_surat_ditolak_403_post(): void
    {
        $kadis = $this->kadis();
        $p = $this->kadis();

        $this->actingAs($kadis)
            ->post(route('undangan.store-mandiri'), $this->payloadValid($p))
            ->assertForbidden();
    }

    // ---------- Form mandiri hanya berisi detail agenda ----------

    public function test_form_undangan_mandiri_hanya_menampilkan_detail_agenda(): void
    {
        $arsiparis = $this->arsiparis();

        $this->actingAs($arsiparis)
            ->get(route('undangan.create-mandiri'))
            ->assertOk()
            ->assertSee('Tambah Undangan Baru')
            ->assertDontSee('Data Surat')
            ->assertSee('Detail Agenda')
            ->assertSee('Teruskan ke')->assertDontSee('name="peserta[]"', false);
    }

    // ---------- Legacy route tanpa suratMasuk redirect ke form mandiri ----------

    public function test_legacy_arsiparis_undangan_tambah_tanpa_surat_redirect(): void
    {
        $arsiparis = $this->arsiparis();

        $this->actingAs($arsiparis)
            ->get('/arsiparis/undangan/tambah')
            ->assertRedirect(route('undangan.create-mandiri'));
    }

    public function test_legacy_admin_undangan_tambah_tanpa_surat_redirect(): void
    {
        $admin = User::factory()->create(['role' => Role::Admin]);

        $this->actingAs($admin)
            ->get('/admin/undangan/tambah')
            ->assertRedirect(route('undangan.create-mandiri'));
    }
}
