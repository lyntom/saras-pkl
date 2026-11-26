<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusDisposisi;
use App\Enums\StatusSurat;
use App\Models\Disposisi;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\Undangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Uji dashboard per role (Fase 8 / PRD Modul 4.9).
 *
 * Dashboard Arsiparis menampilkan statistik arsip lembaga (jumlah surat,
 * undangan, disposisi berjalan/selesai). Dashboard pegawai/pejabat menampilkan
 * ringkasan disposisi yang ditujukan ke dirinya sendiri, dengan breakdown
 * periode. Kedua-duanya diverifikasi lewat variabel view + isi HTML.
 */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function arsiparis(): User
    {
        return User::factory()->create(['role' => Role::Arsiparis]);
    }

    private function kadis(): User
    {
        return User::factory()->create(['role' => Role::KepalaDinas]);
    }

    // ---------- Dashboard Arsiparis ----------

    public function test_dashboard_arsiparis_menghitung_statistik_arsip(): void
    {
        $surat = SuratMasuk::factory()->count(3)->create();
        SuratKeluar::factory()->count(2)->create();
        Undangan::factory()->create();

        // Satu surat berstatus Proses, satu Selesai (untuk card disposisi aktif/selesai)
        $surat->first()->update(['status' => StatusSurat::Proses]);
        $surat->last()->update(['status' => StatusSurat::Selesai]);

        // Disposisi nodes (tidak lagi mempengaruhi statistik card, tapi tetap valid)
        Disposisi::factory()->create([
            'surat_masuk_id' => $surat->first()->id,
            'status' => StatusDisposisi::Diteruskan,
        ]);
        Disposisi::factory()->create([
            'surat_masuk_id' => $surat->first()->id,
            'status' => StatusDisposisi::Selesai,
        ]);

        $response = $this->actingAs($this->arsiparis())->get(route('dashboard'));

        $response->assertOk();
        $response->assertViewHas('isArsiparis', true);
        $response->assertViewHas('statistik', function (array $s) {
            // 3 surat masuk eksplisit. Undangan mandiri tidak membuat surat masuk.
            // disposisi_aktif = surat masuk berstatus Proses = 1
            // disposisi_selesai = surat masuk berstatus Selesai = 1
            return $s['surat_masuk'] === 3
                && $s['surat_keluar'] === 2
                && $s['undangan'] === 1
                && $s['disposisi_aktif'] === 1
                && $s['disposisi_selesai'] === 1;
        });
    }

    public function test_dashboard_arsiparis_menampilkan_surat_terbaru(): void
    {
        SuratMasuk::factory()->create(['perihal' => 'Undangan rapat koordinasi tata ruang']);

        $this->actingAs($this->arsiparis())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Surat Masuk Terbaru')
            ->assertSee('Undangan rapat koordinasi tata ruang');
    }

    // ---------- Dashboard Pegawai/Pejabat ----------

    public function test_dashboard_pegawai_menghitung_disposisi_milik_sendiri(): void
    {
        $kadis = $this->kadis();
        $orangLain = $this->kadis();

        // 2 disposisi untuk saya (dibuat hari ini), 1 untuk orang lain.
        Disposisi::factory()->count(2)->create(['kepada_user_id' => $kadis->id]);
        Disposisi::factory()->create(['kepada_user_id' => $orangLain->id]);

        $response = $this->actingAs($kadis)->get(route('dashboard'));

        $response->assertOk();
        $response->assertViewHas('isArsiparis', false);
        $response->assertViewHas('statistik', function (array $s) {
            return $s['total'] === 2
                && $s['hari_ini'] === 2
                && $s['bulan_ini'] === 2
                && $s['tahun_ini'] === 2;
        });
    }

    public function test_dashboard_pegawai_tidak_menghitung_disposisi_lama_di_breakdown_harian(): void
    {
        $kadis = $this->kadis();

        // Disposisi tahun lalu: masuk total & tahun ... tapi bukan hari/bulan ini.
        Disposisi::factory()->create([
            'kepada_user_id' => $kadis->id,
            'tanggal_disposisi' => now()->subYear(),
        ]);

        $this->actingAs($kadis)
            ->get(route('dashboard'))
            ->assertViewHas('statistik', function (array $s) {
                return $s['total'] === 1
                    && $s['hari_ini'] === 0
                    && $s['bulan_ini'] === 0
                    && $s['tahun_ini'] === 0;
            });
    }

    // ---------- Dashboard Seluruh Role & Varian ----------

    #[Test]
    #[DataProvider('roleDashboardProvider')]
    public function test_dashboard_bisa_diakses_tiap_role_dan_merender_view_yang_tepat(string $roleValue, string $statusJabatan, string $expectedView): void
    {
        $user = User::factory()->create([
            'role' => Role::from($roleValue),
            'status_jabatan' => $statusJabatan,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs($expectedView);
    }

    public function test_dashboard_arsiparis_filter_surat_keluar(): void
    {
        SuratKeluar::factory()->create([
            'nomor_surat' => '001/SK/2026',
            'instansi_tujuan' => 'Dinas Pendidikan',
            'perihal' => 'Pemberitahuan Lomba',
            'tanggal_surat' => '2026-09-01',
        ]);
        SuratKeluar::factory()->create([
            'nomor_surat' => '002/SK/2026',
            'instansi_tujuan' => 'Dinas Kesehatan',
            'perihal' => 'Pengadaan Obat',
            'tanggal_surat' => '2026-09-05',
        ]);

        $response = $this->actingAs($this->arsiparis())->get('/arsiparis/dashboard?kategori=surat_keluar&urut=desc');

        $response->assertOk();
        $response->assertSee('Daftar Surat Keluar');
        $response->assertSee('002/SK/2026');
        $response->assertSee('Dinas Pendidikan');
        $response->assertSee('Pemberitahuan Lomba');
    }

    public function test_dashboard_admin_filter_undangan(): void
    {
        $admin = User::factory()->create(['role' => Role::Admin]);
        Undangan::factory()->create([
            'nama_acara' => 'Rapat Koordinasi Nasional',
            'tanggal_pelaksanaan' => '2026-09-10',
        ]);

        $response = $this->actingAs($admin)->get('/admin/dashboard?kategori=undangan&urut=asc');

        $response->assertOk();
        $response->assertSee('Daftar Undangan');
        $response->assertSee('Rapat Koordinasi Nasional');
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function roleDashboardProvider(): array
    {
        return [
            'admin' => ['admin', 'definitif', 'admin.dashboard'],
            'arsiparis' => ['arsiparis', 'definitif', 'arsiparis.dashboard'],
            'kadis' => ['kepala_dinas', 'definitif', 'kadis.dashboard'],
            'plt-kadis' => ['kepala_dinas', 'plt', 'plt-kadis.dashboard'],
            'plh-kadis' => ['kepala_dinas', 'plh', 'plh-kadis.dashboard'],
            'sekre' => ['sekretaris', 'definitif', 'sekre.dashboard'],
            'plt-sekre' => ['sekretaris', 'plt', 'plt-sekre.dashboard'],
            'plh-sekre' => ['sekretaris', 'plh', 'plh-sekre.dashboard'],
            'kabid' => ['kepala_bidang', 'definitif', 'kabid.dashboard'],
            'plt-kabid' => ['kepala_bidang', 'plt', 'plt-kabid.dashboard'],
            'plh-kabid' => ['kepala_bidang', 'plh', 'plh-kabid.dashboard'],
            'kasubbag' => ['kepala_sub_bagian', 'definitif', 'kasubbag.dashboard'],
            'plt-kasubbag' => ['kepala_sub_bagian', 'plt', 'plt-kasubbag.dashboard'],
            'plh-kasubbag' => ['kepala_sub_bagian', 'plh', 'plh-kasubbag.dashboard'],
            'staf' => ['staf', 'definitif', 'staf.dashboard'],
            'jafung' => ['jafung', 'definitif', 'staf.dashboard'],
        ];
    }
}
