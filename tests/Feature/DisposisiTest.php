<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\SifatSurat;
use App\Enums\StatusDisposisi;
use App\Enums\StatusSurat;
use App\Jobs\KirimNotifikasiWa;
use App\Models\Disposisi;
use App\Models\Instruksi;
use App\Models\LaporanDisposisi;
use App\Models\SuratMasuk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class DisposisiTest extends TestCase
{
    use RefreshDatabase;

    // ---------- Helper pembuat user per role ----------

    private function kadis(): User
    {
        return User::factory()->create(['role' => Role::KepalaDinas]);
    }

    private function sekretaris(): User
    {
        return User::factory()->create(['role' => Role::Sekretaris]);
    }

    private function kepalaBidang(): User
    {
        return User::factory()->create(['role' => Role::KepalaBidang]);
    }

    private function stafTeknis(): User
    {
        return User::factory()->create(['role' => Role::Staf]);
    }

    // ---------- Akses kotak masuk ----------

    public function test_arsiparis_tidak_bisa_akses_kotak_masuk_disposisi(): void
    {
        $arsiparis = User::factory()->create(['role' => Role::Arsiparis]);

        $this->actingAs($arsiparis)
            ->get(route('disposisi.index'))
            ->assertForbidden();
    }

    public function test_kadis_melihat_surat_yang_perlu_disposisi_awal(): void
    {
        $kadis = $this->kadis();
        SuratMasuk::factory()->create([
            'diteruskan_ke' => $kadis->id,
            'perihal' => 'Permohonan audiensi warga',
        ]);

        $this->actingAs($kadis)
            ->get(route('disposisi.index'))
            ->assertOk()
            ->assertSee('Permohonan audiensi warga');
    }

    // ---------- Disposisi awal (Kadis) ----------

    public function test_kadis_bisa_membuat_disposisi_awal(): void
    {
        $kadis = $this->kadis();
        $sekretaris = $this->sekretaris();
        $instruksi = Instruksi::factory()->count(2)->create();
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);

        $response = $this->actingAs($kadis)->post(route('disposisi.store', $surat), [
            'sifat_surat' => SifatSurat::Penting->value,
            'kepada_user_id' => $sekretaris->id,
            'catatan_arahan' => 'Segera tindak lanjuti.',
            'instruksi' => $instruksi->pluck('id')->all(),
        ]);

        $response->assertRedirect(route('surat-masuk.disposisi', $surat));

        // Node akar tercatat dengan status "diteruskan".
        $this->assertDatabaseHas('disposisis', [
            'surat_masuk_id' => $surat->id,
            'parent_id' => null,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $sekretaris->id,
            'status' => StatusDisposisi::Diteruskan->value,
        ]);

        // Surat berubah jadi "proses" & sifat surat terisi.
        $surat->refresh();
        $this->assertSame(StatusSurat::Proses, $surat->status);
        $this->assertSame(SifatSurat::Penting, $surat->sifat_surat);

        // Instruksi ter-attach ke node.
        $this->assertCount(2, $surat->disposisiAwal->instruksis);
    }

    public function test_disposisi_awal_wajib_pilih_instruksi(): void
    {
        $kadis = $this->kadis();
        $sekretaris = $this->sekretaris();
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);

        $this->actingAs($kadis)
            ->post(route('disposisi.store', $surat), [
                'sifat_surat' => SifatSurat::Biasa->value,
                'kepada_user_id' => $sekretaris->id,
                // instruksi sengaja dikosongkan
            ])
            ->assertSessionHasErrors('instruksi');

        $this->assertDatabaseCount('disposisis', 0);
    }

    public function test_kadis_bukan_tujuan_tidak_bisa_buat_disposisi_awal(): void
    {
        $kadisTujuan = $this->kadis();
        $kadisLain = $this->kadis();
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadisTujuan->id]);

        $this->actingAs($kadisLain)
            ->get(route('disposisi.create', $surat))
            ->assertForbidden();
    }

    public function test_tidak_bisa_membuat_disposisi_awal_dua_kali(): void
    {
        $kadis = $this->kadis();
        $sekretaris = $this->sekretaris();
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);
        Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $sekretaris->id,
        ]);

        // Disposisi awal sudah ada → form create ditolak (cegah dobel node akar).
        $this->actingAs($kadis)
            ->get(route('disposisi.create', $surat))
            ->assertForbidden();
    }

    // ---------- Penerusan (sub-disposisi) ----------

    public function test_sekretaris_bisa_meneruskan_ke_kepala_bidang(): void
    {
        $kadis = $this->kadis();
        $sekretaris = $this->sekretaris();
        $kabid = $this->kepalaBidang();
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);
        $awal = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $sekretaris->id,
        ]);

        $response = $this->actingAs($sekretaris)->post(route('disposisi.teruskan.store', $awal), ['instruksi' => [Instruksi::factory()->create()->id],
            'kepada_user_id' => $kabid->id,
            'catatan_arahan' => 'Mohon ditindaklanjuti.',
        ]);

        $response->assertRedirect(route('surat-masuk.disposisi', $surat->id));

        // Node anak tercipta dengan parent = node awal.
        $this->assertDatabaseHas('disposisis', [
            'parent_id' => $awal->id,
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $sekretaris->id,
            'kepada_user_id' => $kabid->id,
        ]);

        // Node induk kini berstatus "ditindaklanjuti".
        $this->assertSame(StatusDisposisi::Ditindaklanjuti, $awal->fresh()->status);
    }

    public function test_staf_teknis_tidak_bisa_meneruskan(): void
    {
        $kabid = $this->kepalaBidang();
        $staf = $this->stafTeknis();
        $surat = SuratMasuk::factory()->create();
        $disposisi = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $kabid->id,
            'kepada_user_id' => $staf->id,
        ]);

        // Staf teknis adalah ujung rantai — tidak boleh meneruskan.
        $this->actingAs($staf)
            ->get(route('disposisi.teruskan.create', $disposisi))
            ->assertForbidden();
    }

    public function test_penerima_lain_tidak_bisa_meneruskan_node_bukan_miliknya(): void
    {
        $kadis = $this->kadis();
        $sekretaris = $this->sekretaris();
        $sekretarisLain = $this->sekretaris();
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);
        $awal = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $sekretaris->id,
        ]);

        // Sekretaris lain (bukan penerima node) tidak boleh meneruskan.
        $this->actingAs($sekretarisLain)
            ->get(route('disposisi.teruskan.create', $awal))
            ->assertForbidden();
    }

    public function test_penerusan_ke_role_yang_salah_ditolak(): void
    {
        $kadis = $this->kadis();
        $sekretaris = $this->sekretaris();
        $staf = $this->stafTeknis();
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);
        $awal = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $sekretaris->id,
        ]);

        // Sekretaris hanya boleh meneruskan ke Kepala Bidang, bukan langsung ke Staf.
        $this->actingAs($sekretaris)
            ->post(route('disposisi.teruskan.store', $awal), ['instruksi' => [Instruksi::factory()->create()->id],
                'kepada_user_id' => $staf->id,
            ])
            ->assertSessionHasErrors('kepada_user_id');

        // Tidak ada node anak baru yang tercipta.
        $this->assertDatabaseCount('disposisis', 1);
    }

    // ---------- Lihat pohon ----------

    public function test_pihak_tak_terlibat_tidak_bisa_lihat_pohon(): void
    {
        $kadis = $this->kadis();
        $sekretaris = $this->sekretaris();
        $kabidLain = $this->kepalaBidang();
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);
        Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $sekretaris->id,
        ]);

        $this->actingAs($kabidLain)
            ->get(route('surat-masuk.disposisi', $surat))
            ->assertForbidden();
    }

    public function test_penerima_bisa_lihat_pohon(): void
    {
        $kadis = $this->kadis();
        $sekretaris = $this->sekretaris();
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);
        Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $sekretaris->id,
        ]);

        $this->actingAs($sekretaris)
            ->get(route('surat-masuk.disposisi', $surat))
            ->assertOk()
            ->assertViewIs('disposisi.tree');
    }

    public function test_pohon_menampilkan_semua_akar_dan_laporan_cabang_kedua(): void
    {
        $kadis = User::factory()->create(['role' => Role::KepalaDinas]);
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);
        $akar = Disposisi::factory()->count(2)->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $kadis->id,
            'parent_id' => null,
        ]);
        $anak = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'parent_id' => $akar[1]->id,
            'dari_user_id' => $akar[1]->kepada_user_id,
        ]);
        LaporanDisposisi::factory()->create([
            'disposisi_id' => $anak->id,
            'uraian_hasil' => 'Laporan dari cabang kedua terlihat.',
        ]);

        $this->actingAs($kadis)->get(route('surat-masuk.disposisi', $surat))
            ->assertOk()
            ->assertSee($akar[0]->kepadaUser->name)
            ->assertSee($akar[1]->kepadaUser->name)
            ->assertSee('Laporan dari cabang kedua terlihat.');
    }

    public function test_cabang_baru_mengembalikan_status_surat_ke_proses(): void
    {
        Bus::fake([KirimNotifikasiWa::class]);
        $sekre = User::factory()->create(['role' => Role::Sekretaris]);
        $surat = SuratMasuk::factory()->create(['status' => StatusSurat::Selesai]);
        $akar = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'kepada_user_id' => $sekre->id,
            'status' => StatusDisposisi::Ditindaklanjuti,
        ]);
        Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'parent_id' => $akar->id,
            'status' => StatusDisposisi::Selesai,
        ]);
        $kabid = User::factory()->create(['role' => Role::KepalaBidang]);

        $this->actingAs($sekre)->post(route('disposisi.teruskan.store', $akar), [
            'kepada_user_id' => $kabid->id,
            'lainnya' => true,
            'instruksi_lainnya' => 'Tindak lanjuti cabang tambahan.',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(StatusSurat::Proses, $surat->fresh()->status);
    }

    public function test_route_legacy_disposisi_awal_mengotorisasi_surat_yang_dipilih(): void
    {
        Bus::fake([KirimNotifikasiWa::class]);
        $kadis = User::factory()->create(['role' => Role::KepalaDinas]);
        $sekre = User::factory()->create(['role' => Role::Sekretaris]);
        $instruksi = Instruksi::factory()->create();
        $this->actingAs($kadis);

        foreach (['kadis', 'plt-kadis', 'plh-kadis'] as $prefix) {
            $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);
            $this->post("/{$prefix}/disposisi/store", [
                'surat_masuk_id' => $surat->id,
                'sifat_surat' => 'biasa',
                'kepada_user_id' => $sekre->id,
                'instruksi' => [$instruksi->id],
            ])->assertRedirect(route('surat-masuk.disposisi', $surat))->assertSessionHasNoErrors();
            $this->assertDatabaseHas('disposisis', ['surat_masuk_id' => $surat->id, 'kepada_user_id' => $sekre->id]);
        }
    }
}
