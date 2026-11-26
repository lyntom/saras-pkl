<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusDisposisi;
use App\Models\Disposisi;
use App\Models\Instruksi;
use App\Models\SuratMasuk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Menguji alur disposisi berjenjang:
 *   Kadis → Sekretaris (+Plt/Plh)
 *   Sekretaris → Kabid/Kasubbag (+Plt/Plh)
 *   Kabid/Kasubbag → Jafung/Staf
 *   Kasubbag → Staf
 *   Staf = ujung rantai (hanya lapor)
 *   Kadis = hanya buat disposisi awal (tidak meneruskan)
 *
 * Juga menguji tombol Teruskan di pohon disposisi (_node partial).
 */
class AlurDisposisiTest extends TestCase
{
    use RefreshDatabase;

    // ---------- Helper ----------

    private function kadis(): User
    {
        return User::factory()->create([
            'role' => Role::KepalaDinas,
            'jabatan_lengkap' => 'Kepala Dinas',
        ]);
    }

    private function sekretaris(): User
    {
        return User::factory()->create([
            'role' => Role::Sekretaris,
            'jabatan_lengkap' => 'Sekretaris',
        ]);
    }

    private function pltSekretaris(): User
    {
        return User::factory()->create([
            'role' => Role::Sekretaris,
            'jabatan_lengkap' => 'Plt. Sekretaris',
            'status_jabatan' => 'plt',
        ]);
    }

    private function kabid(): User
    {
        return User::factory()->create([
            'role' => Role::KepalaBidang,
            'jabatan_lengkap' => 'Kepala Bidang Kawasan Permukiman',
        ]);
    }

    private function plhKabid(): User
    {
        return User::factory()->create([
            'role' => Role::KepalaBidang,
            'jabatan_lengkap' => 'Plh. Kepala Bidang',
            'status_jabatan' => 'plh',
        ]);
    }

    private function kasubbag(): User
    {
        return User::factory()->create([
            'role' => Role::KepalaSubBagian,
            'jabatan_lengkap' => 'Kepala Sub Bagian Umum',
        ]);
    }

    private function pltKasubbag(): User
    {
        return User::factory()->create([
            'role' => Role::KepalaSubBagian,
            'jabatan_lengkap' => 'Plt. Kepala Sub Bagian',
            'status_jabatan' => 'plt',
        ]);
    }

    private function staf(): User
    {
        return User::factory()->create([
            'role' => Role::Staf,
            'jabatan_lengkap' => 'Staf Teknis',
        ]);
    }

    private function instruksi(): Instruksi
    {
        return Instruksi::factory()->create(['aktif' => true]);
    }

    // ---------- User model helpers ----------

    public function test_kasubbag_memiliki_role_tersendiri(): void
    {
        $kasubbag = $this->kasubbag();
        $this->assertTrue($kasubbag->hasRole(Role::KepalaSubBagian));
        $this->assertFalse($kasubbag->hasRole(Role::KepalaBidang));

        $pltKasubbag = $this->pltKasubbag();
        $this->assertTrue($pltKasubbag->hasRole(Role::KepalaSubBagian));
        $this->assertFalse($pltKasubbag->hasRole(Role::KepalaBidang));
    }

    public function test_kabid_memiliki_role_tersendiri(): void
    {
        $kabid = $this->kabid();
        $this->assertTrue($kabid->hasRole(Role::KepalaBidang));
        $this->assertFalse($kabid->hasRole(Role::KepalaSubBagian));

        $plhKabid = $this->plhKabid();
        $this->assertTrue($plhKabid->hasRole(Role::KepalaBidang));
        $this->assertFalse($plhKabid->hasRole(Role::KepalaSubBagian));
    }

    public function test_bisa_meneruskan_benar_per_role(): void
    {
        // Bisa meneruskan: Sekretaris, Kabid, Kasubbag
        $this->assertTrue($this->sekretaris()->bisaMeneruskan());
        $this->assertTrue($this->kabid()->bisaMeneruskan());
        $this->assertTrue($this->kasubbag()->bisaMeneruskan());

        // Tidak bisa meneruskan: Kadis, Staf
        $this->assertFalse($this->kadis()->bisaMeneruskan());
        $this->assertFalse($this->staf()->bisaMeneruskan());
    }

    // ---------- Scope bawahanDisposisi ----------

    public function test_kadis_bawahan_hanya_sekretaris(): void
    {
        $kadis = $this->kadis();
        $sekretaris = $this->sekretaris();
        $kabid = $this->kabid();
        $staf = $this->staf();

        $bawahan = User::query()->bawahanDisposisi($kadis)->pluck('id')->all();

        $this->assertContains($sekretaris->id, $bawahan);
        $this->assertNotContains($kabid->id, $bawahan);
        $this->assertNotContains($staf->id, $bawahan);
    }

    public function test_sekretaris_bawahan_kabid_dan_kasubbag(): void
    {
        $sekretaris = $this->sekretaris();
        $kabid = $this->kabid();
        $kasubbag = $this->kasubbag();
        $staf = $this->staf();

        $bawahan = User::query()->bawahanDisposisi($sekretaris)->pluck('id')->all();

        $this->assertContains($kabid->id, $bawahan);
        $this->assertContains($kasubbag->id, $bawahan);
        $this->assertNotContains($staf->id, $bawahan);
    }

    public function test_kabid_bawahan_hanya_pelaksana(): void
    {
        $kabid = $this->kabid();
        $kasubbag = $this->kasubbag();
        $pltKasubbag = $this->pltKasubbag();
        $staf = $this->staf();
        $sekretaris = $this->sekretaris();

        $bawahan = User::query()->bawahanDisposisi($kabid)->pluck('id')->all();

        $this->assertNotContains($kasubbag->id, $bawahan);
        $this->assertNotContains($pltKasubbag->id, $bawahan);
        $this->assertContains($staf->id, $bawahan);
        $this->assertNotContains($sekretaris->id, $bawahan);
    }

    public function test_kasubbag_bawahan_hanya_staf(): void
    {
        $kasubbag = $this->kasubbag();
        $staf = $this->staf();
        $kabid = $this->kabid();

        $bawahan = User::query()->bawahanDisposisi($kasubbag)->pluck('id')->all();

        $this->assertContains($staf->id, $bawahan);
        $this->assertNotContains($kabid->id, $bawahan);
    }

    public function test_staf_tidak_punya_bawahan(): void
    {
        $staf = $this->staf();
        $bawahan = User::query()->bawahanDisposisi($staf)->get();

        $this->assertTrue($bawahan->isEmpty());
    }

    // ---------- Penerusan disposisi yang sah ----------

    public function test_sekretaris_bisa_meneruskan_ke_kabid(): void
    {
        $kadis = $this->kadis();
        $sekretaris = $this->sekretaris();
        $kabid = $this->kabid();
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);
        $node = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $sekretaris->id,
            'status' => StatusDisposisi::Diteruskan,
        ]);

        $response = $this->actingAs($sekretaris)->post(route('disposisi.teruskan.store', $node), ['instruksi' => [Instruksi::factory()->create()->id],
            'kepada_user_id' => $kabid->id,
            'catatan_arahan' => 'Mohon ditindaklanjuti.',
        ]);

        $response->assertRedirect(route('surat-masuk.disposisi', $surat->id));

        $this->assertDatabaseHas('disposisis', [
            'parent_id' => $node->id,
            'dari_user_id' => $sekretaris->id,
            'kepada_user_id' => $kabid->id,
        ]);
    }

    public function test_kabid_bisa_meneruskan_ke_staf(): void
    {
        $kadis = $this->kadis();
        $sekretaris = $this->sekretaris();
        $kabid = $this->kabid();
        $staf = $this->staf();
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);

        $node = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $sekretaris->id,
            'kepada_user_id' => $kabid->id,
            'status' => StatusDisposisi::Diteruskan,
        ]);

        $response = $this->actingAs($kabid)->post(route('disposisi.teruskan.store', $node), ['instruksi' => [Instruksi::factory()->create()->id],
            'kepada_user_id' => $staf->id,
            'catatan_arahan' => 'Koordinasikan dengan staf.',
        ]);

        $response->assertRedirect(route('surat-masuk.disposisi', $surat->id));

        $this->assertDatabaseHas('disposisis', [
            'parent_id' => $node->id,
            'dari_user_id' => $kabid->id,
            'kepada_user_id' => $staf->id,
        ]);
    }

    public function test_kasubbag_bisa_meneruskan_ke_staf(): void
    {
        $kadis = $this->kadis();
        $kasubbag = $this->kasubbag();
        $staf = $this->staf();
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);

        $node = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $this->kabid()->id,
            'kepada_user_id' => $kasubbag->id,
            'status' => StatusDisposisi::Diteruskan,
        ]);

        $response = $this->actingAs($kasubbag)->post(route('disposisi.teruskan.store', $node), ['instruksi' => [Instruksi::factory()->create()->id],
            'kepada_user_id' => $staf->id,
        ]);

        $response->assertRedirect(route('surat-masuk.disposisi', $surat->id));

        $this->assertDatabaseHas('disposisis', [
            'parent_id' => $node->id,
            'dari_user_id' => $kasubbag->id,
            'kepada_user_id' => $staf->id,
        ]);
    }

    // ---------- Penerusan yang ditolak ----------

    public function test_sekretaris_bisa_meneruskan_langsung_ke_kasubbag(): void
    {
        $kadis = $this->kadis();
        $sekretaris = $this->sekretaris();
        $kasubbag = $this->kasubbag();
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);
        $node = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $sekretaris->id,
            'status' => StatusDisposisi::Diteruskan,
        ]);

        $this->actingAs($sekretaris)
            ->post(route('disposisi.teruskan.store', $node), ['instruksi' => [Instruksi::factory()->create()->id],
                'kepada_user_id' => $kasubbag->id,
            ])
            ->assertSessionHasNoErrors()->assertRedirect();

        // Satu node anak dibuat untuk Kasubbag
        $this->assertDatabaseCount('disposisis', 2);
    }

    public function test_sekretaris_ditolak_meneruskan_langsung_ke_staf(): void
    {
        $kadis = $this->kadis();
        $sekretaris = $this->sekretaris();
        $staf = $this->staf();
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);
        $node = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $sekretaris->id,
            'status' => StatusDisposisi::Diteruskan,
        ]);

        $this->actingAs($sekretaris)
            ->post(route('disposisi.teruskan.store', $node), ['instruksi' => [Instruksi::factory()->create()->id],
                'kepada_user_id' => $staf->id,
            ])
            ->assertSessionHasErrors('kepada_user_id');

        $this->assertDatabaseCount('disposisis', 1);
    }

    public function test_kabid_ditolak_meneruskan_langsung_ke_kasubbag(): void
    {
        $kadis = $this->kadis();
        $kabid = $this->kabid();
        $kasubbag = $this->kasubbag();
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);
        $node = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $this->sekretaris()->id,
            'kepada_user_id' => $kabid->id,
            'status' => StatusDisposisi::Diteruskan,
        ]);

        $this->actingAs($kabid)
            ->post(route('disposisi.teruskan.store', $node), ['instruksi' => [Instruksi::factory()->create()->id],
                'kepada_user_id' => $kasubbag->id,
            ])
            ->assertSessionHasErrors('kepada_user_id');

        $this->assertDatabaseCount('disposisis', 1);
    }

    public function test_staf_tidak_bisa_meneruskan(): void
    {
        $staf = $this->staf();
        $surat = SuratMasuk::factory()->create();
        $node = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $this->kasubbag()->id,
            'kepada_user_id' => $staf->id,
            'status' => StatusDisposisi::Diteruskan,
        ]);

        $this->actingAs($staf)
            ->get(route('disposisi.teruskan.create', $node))
            ->assertForbidden();

        $stafLain = $this->staf();
        $this->actingAs($staf)
            ->post(route('disposisi.teruskan.store', $node), ['instruksi' => [Instruksi::factory()->create()->id],
                'kepada_user_id' => $stafLain->id,
            ])
            ->assertForbidden();
    }

    public function test_kadis_tidak_bisa_meneruskan_node_yang_diterima(): void
    {
        $kadis = $this->kadis();
        $sekretaris = $this->sekretaris();
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);

        // Simulasi: seseorang meneruskan node ke Kadis (tidak valid normalnya, tapi uji policy)
        $node = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $sekretaris->id,
            'kepada_user_id' => $kadis->id,
            'status' => StatusDisposisi::Diteruskan,
        ]);

        $this->actingAs($kadis)
            ->get(route('disposisi.teruskan.create', $node))
            ->assertForbidden();
    }

    // ---------- Tombol Teruskan di pohon disposisi (_node.blade.php) ----------

    public function test_tombol_teruskan_muncul_untuk_sekretaris_di_pohon(): void
    {
        $kadis = $this->kadis();
        $sekretaris = $this->sekretaris();
        $kabid = $this->kabid();
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);

        $awal = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'parent_id' => null,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $sekretaris->id,
            'status' => StatusDisposisi::Diteruskan,
        ]);
        $awal->load(['dariUser', 'kepadaUser', 'instruksis', 'laporan', 'childrenRecursive']);

        $response = $this->actingAs($sekretaris)->get(route('surat-masuk.disposisi', $surat));
        $response->assertOk()
            ->assertSee('Teruskan')
            ->assertSee(route('disposisi.teruskan.create', $awal));
    }

    public function test_tombol_teruskan_muncul_untuk_kabid_di_pohon(): void
    {
        $kadis = $this->kadis();
        $sekretaris = $this->sekretaris();
        $kabid = $this->kabid();
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);

        $awal = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'parent_id' => null,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $sekretaris->id,
            'status' => StatusDisposisi::Ditindaklanjuti,
        ]);
        $lanjutan = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'parent_id' => $awal->id,
            'dari_user_id' => $sekretaris->id,
            'kepada_user_id' => $kabid->id,
            'status' => StatusDisposisi::Diteruskan,
        ]);

        $response = $this->actingAs($kabid)->get(route('surat-masuk.disposisi', $surat));
        $response->assertOk()
            ->assertSee(route('disposisi.teruskan.create', $lanjutan));
    }

    public function test_tombol_teruskan_muncul_untuk_kasubbag_di_pohon(): void
    {
        $kadis = $this->kadis();
        $kabid = $this->kabid();
        $kasubbag = $this->kasubbag();
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);

        $awal = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'parent_id' => null,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $this->sekretaris()->id,
            'status' => StatusDisposisi::Ditindaklanjuti,
        ]);
        $lanjutan = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'parent_id' => $awal->id,
            'dari_user_id' => $this->sekretaris()->id,
            'kepada_user_id' => $kabid->id,
            'status' => StatusDisposisi::Ditindaklanjuti,
        ]);
        $nodeKasubbag = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'parent_id' => $lanjutan->id,
            'dari_user_id' => $kabid->id,
            'kepada_user_id' => $kasubbag->id,
            'status' => StatusDisposisi::Diteruskan,
        ]);

        $response = $this->actingAs($kasubbag)->get(route('surat-masuk.disposisi', $surat));
        $response->assertOk()
            ->assertSee(route('disposisi.teruskan.create', $nodeKasubbag));
    }

    public function test_tombol_teruskan_tidak_muncul_untuk_staf_di_pohon(): void
    {
        $kadis = $this->kadis();
        $kasubbag = $this->kasubbag();
        $staf = $this->staf();
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);

        $awal = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'parent_id' => null,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $this->sekretaris()->id,
            'status' => StatusDisposisi::Ditindaklanjuti,
        ]);
        $nodeStaf = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'parent_id' => $awal->id,
            'dari_user_id' => $kasubbag->id,
            'kepada_user_id' => $staf->id,
            'status' => StatusDisposisi::Diteruskan,
        ]);

        $response = $this->actingAs($staf)->get(route('surat-masuk.disposisi', $surat));
        $response->assertOk()
            ->assertDontSee(route('disposisi.teruskan.create', $nodeStaf));
    }

    public function test_tombol_teruskan_tidak_muncul_untuk_kadis_di_pohon(): void
    {
        $kadis = $this->kadis();
        $sekretaris = $this->sekretaris();
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);

        $awal = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'parent_id' => null,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $sekretaris->id,
            'status' => StatusDisposisi::Diteruskan,
        ]);

        // Kadis melihat pohon: tombol Teruskan pada node milik Sekretaris
        // tidak boleh muncul untuk Kadis (node bukan milik Kadis).
        // Dan Kadis memang tidak ada node yang dia terima di sini.
        $response = $this->actingAs($kadis)->get(route('surat-masuk.disposisi', $surat));
        $response->assertOk();
        // Kadis melihat pohon tapi tombol teruskan tidak tampak (tidak ada node kepada_user_id = kadis)
        $response->assertDontSee('➡️ Teruskan');
    }

    // ---------- Plt/Plh varian disposisi ----------

    public function test_plt_sekretaris_bisa_meneruskan_ke_kabid(): void
    {
        $kadis = $this->kadis();
        $pltSekre = $this->pltSekretaris();
        $kabid = $this->kabid();
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);
        $node = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $pltSekre->id,
            'status' => StatusDisposisi::Diteruskan,
        ]);

        $response = $this->actingAs($pltSekre)->post(route('disposisi.teruskan.store', $node), ['instruksi' => [Instruksi::factory()->create()->id],
            'kepada_user_id' => $kabid->id,
        ]);

        $response->assertRedirect(route('surat-masuk.disposisi', $surat->id));

        $this->assertDatabaseHas('disposisis', [
            'parent_id' => $node->id,
            'dari_user_id' => $pltSekre->id,
            'kepada_user_id' => $kabid->id,
        ]);
    }

    public function test_plh_kabid_bisa_meneruskan_ke_staf(): void
    {
        $plhKabid = $this->plhKabid();
        $staf = $this->staf();
        $surat = SuratMasuk::factory()->create();
        $node = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $this->sekretaris()->id,
            'kepada_user_id' => $plhKabid->id,
            'status' => StatusDisposisi::Diteruskan,
        ]);

        $response = $this->actingAs($plhKabid)->post(route('disposisi.teruskan.store', $node), ['instruksi' => [Instruksi::factory()->create()->id],
            'kepada_user_id' => $staf->id,
        ]);

        $response->assertRedirect(route('surat-masuk.disposisi', $surat->id));

        $this->assertDatabaseHas('disposisis', [
            'parent_id' => $node->id,
            'dari_user_id' => $plhKabid->id,
            'kepada_user_id' => $staf->id,
        ]);
    }

    public function test_plt_kasubbag_bisa_meneruskan_ke_staf(): void
    {
        $pltKasubbag = $this->pltKasubbag();
        $staf = $this->staf();
        $surat = SuratMasuk::factory()->create();
        $node = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $this->kabid()->id,
            'kepada_user_id' => $pltKasubbag->id,
            'status' => StatusDisposisi::Diteruskan,
        ]);

        $response = $this->actingAs($pltKasubbag)->post(route('disposisi.teruskan.store', $node), ['instruksi' => [Instruksi::factory()->create()->id],
            'kepada_user_id' => $staf->id,
        ]);

        $response->assertRedirect(route('surat-masuk.disposisi', $surat->id));

        $this->assertDatabaseHas('disposisis', [
            'parent_id' => $node->id,
            'dari_user_id' => $pltKasubbag->id,
            'kepada_user_id' => $staf->id,
        ]);
    }

    // ---------- Disposisi awal Kadis -> hanya Sekretaris ----------

    public function test_disposisi_awal_kadis_ditolak_ke_kabid(): void
    {
        $kadis = $this->kadis();
        $kabid = $this->kabid();
        $instruksi = $this->instruksi();
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);

        $this->actingAs($kadis)
            ->post(route('disposisi.store', $surat), [
                'sifat_surat' => 'biasa',
                'kepada_user_id' => $kabid->id,
                'instruksi' => [$instruksi->id],
            ])
            ->assertSessionHasErrors('kepada_user_id');

        $this->assertDatabaseCount('disposisis', 0);
    }

    public function test_disposisi_awal_kadis_berhasil_ke_sekretaris(): void
    {
        $kadis = $this->kadis();
        $sekretaris = $this->sekretaris();
        $instruksi = $this->instruksi();
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);

        $response = $this->actingAs($kadis)
            ->post(route('disposisi.store', $surat), [
                'sifat_surat' => 'biasa',
                'kepada_user_id' => $sekretaris->id,
                'instruksi' => [$instruksi->id],
            ]);

        $response->assertRedirect(route('surat-masuk.disposisi', $surat));

        $this->assertDatabaseHas('disposisis', [
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $sekretaris->id,
        ]);
    }
}
