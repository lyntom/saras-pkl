<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\SifatSurat;
use App\Enums\StatusDisposisi;
use App\Models\Disposisi;
use App\Models\SuratMasuk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegacyOtorisasiTest extends TestCase
{
    use RefreshDatabase;

    private array $rolePrefixes = [
        'kadis', 'plt-kadis', 'plh-kadis',
        'sekre', 'plt-sekre', 'plh-sekre',
        'kabid', 'plt-kabid', 'plh-kabid',
        'kasubbag', 'plt-kasubbag', 'plh-kasubbag',
        'staf',
    ];

    public function test_user_tak_terlibat_mendapat_403_di_semua_prefix_role_untuk_surat_rahasia(): void
    {
        $arsiparis = User::factory()->create(['role' => Role::Arsiparis]);
        $kadis = User::factory()->create(['role' => Role::KepalaDinas]);
        $sekretaris = User::factory()->create(['role' => Role::Sekretaris]);

        // Surat rahasia hanya diketahui Kadis dan diteruskan ke Sekretaris
        $rahasiaSurat = SuratMasuk::factory()->create([
            'sifat_surat' => SifatSurat::Rahasia,
            'dicatat_oleh' => $arsiparis->id,
            'diteruskan_ke' => $kadis->id,
        ]);

        $rahasiaDisposisi = Disposisi::factory()->create([
            'surat_masuk_id' => $rahasiaSurat->id,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $sekretaris->id,
            'status' => StatusDisposisi::Diteruskan,
        ]);

        // User asing yang sama sekali tidak terlibat dalam surat rahasia
        $userTakTerlibat = User::factory()->create(['role' => Role::Staf]);

        foreach ($this->rolePrefixes as $prefix) {
            // 1. Pohon disposisi & detail harus 403 Forbidden
            $this->actingAs($userTakTerlibat)
                ->get("/{$prefix}/pohon-disposisi/{$rahasiaSurat->id}")
                ->assertForbidden();

            $this->actingAs($userTakTerlibat)
                ->get("/{$prefix}/disposisi/detail/{$rahasiaSurat->id}")
                ->assertForbidden();

            $this->actingAs($userTakTerlibat)
                ->get("/{$prefix}/disposisi/pohon/{$rahasiaSurat->id}")
                ->assertForbidden();

            // 2. Disposisi buat awal harus 403 Forbidden
            $this->actingAs($userTakTerlibat)
                ->get("/{$prefix}/disposisi/buat/{$rahasiaSurat->id}")
                ->assertForbidden();

            // 3. Disposisi teruskan harus 403 Forbidden
            $this->actingAs($userTakTerlibat)
                ->get("/{$prefix}/disposisi/teruskan/{$rahasiaDisposisi->id}")
                ->assertForbidden();

            // 4. Laporan buat harus 403 Forbidden
            $this->actingAs($userTakTerlibat)
                ->get("/{$prefix}/laporan/buat/{$rahasiaDisposisi->id}")
                ->assertForbidden();

            // 5. POST simpan disposisi & laporan harus 403 Forbidden
            $this->actingAs($userTakTerlibat)
                ->post("/{$prefix}/disposisi/store", [
                    'surat_masuk_id' => $rahasiaSurat->id,
                    'sifat_surat' => 'rahasia',
                    'kepada_user_id' => $sekretaris->id,
                ])
                ->assertForbidden();

            $this->actingAs($userTakTerlibat)
                ->post("/{$prefix}/laporan/store", [
                    'disposisi_id' => $rahasiaDisposisi->id,
                    'uraian_hasil' => 'Mencoba submit laporan ilegal',
                ])
                ->assertForbidden();
        }
    }

    public function test_rute_legacy_tanpa_id_tidak_membocorkan_surat_rahasia_dan_mengembalikan_404(): void
    {
        $arsiparis = User::factory()->create(['role' => Role::Arsiparis]);
        $kadis = User::factory()->create(['role' => Role::KepalaDinas]);
        $sekretaris = User::factory()->create(['role' => Role::Sekretaris]);

        // Buat surat rahasia terbaru di database
        $rahasiaSurat = SuratMasuk::factory()->create([
            'sifat_surat' => SifatSurat::Rahasia,
            'dicatat_oleh' => $arsiparis->id,
            'diteruskan_ke' => $kadis->id,
        ]);

        Disposisi::factory()->create([
            'surat_masuk_id' => $rahasiaSurat->id,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $sekretaris->id,
            'status' => StatusDisposisi::Diteruskan,
        ]);

        // User asing yang tidak memiliki tugas apapun
        $userTakTerlibat = User::factory()->create(['role' => Role::Staf]);

        foreach ($this->rolePrefixes as $prefix) {
            // Tanpa ID: Harus 404 (tidak boleh fallback mengambil $rahasiaSurat)
            $this->actingAs($userTakTerlibat)
                ->get("/{$prefix}/pohon-disposisi")
                ->assertNotFound();

            $this->actingAs($userTakTerlibat)
                ->get("/{$prefix}/disposisi/detail")
                ->assertNotFound();

            $this->actingAs($userTakTerlibat)
                ->get("/{$prefix}/disposisi/teruskan")
                ->assertNotFound();

            $this->actingAs($userTakTerlibat)
                ->get("/{$prefix}/laporan/buat")
                ->assertNotFound();

            $this->actingAs($userTakTerlibat)
                ->get("/{$prefix}/disposisi/buat")
                ->assertNotFound();
        }
    }

    public function test_user_yang_terlibat_tetap_dapat_mengakses_rute(): void
    {
        $arsiparis = User::factory()->create(['role' => Role::Arsiparis]);
        $kadis = User::factory()->create(['role' => Role::KepalaDinas]);
        $sekretaris = User::factory()->create(['role' => Role::Sekretaris]);

        $surat = SuratMasuk::factory()->create([
            'sifat_surat' => SifatSurat::Rahasia,
            'dicatat_oleh' => $arsiparis->id,
            'diteruskan_ke' => $kadis->id,
        ]);

        $disposisi = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $sekretaris->id,
            'status' => StatusDisposisi::Diteruskan,
        ]);

        // Sekretaris terlibat di rantai disposisi, boleh melihat pohon disposisi
        $this->actingAs($sekretaris)
            ->get("/sekre/pohon-disposisi/{$surat->id}")
            ->assertOk();

        // Sekretaris adalah penerima node yang belum selesai, boleh membuka form teruskan
        $this->actingAs($sekretaris)
            ->get("/sekre/disposisi/teruskan/{$disposisi->id}")
            ->assertOk();

        // Kadis adalah penerima penerusan surat, boleh melihat pohon disposisi
        $this->actingAs($kadis)
            ->get("/kadis/pohon-disposisi/{$surat->id}")
            ->assertOk();
    }
}
