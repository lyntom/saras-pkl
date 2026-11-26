<?php

namespace Tests\Feature;

use App\Enums\KategoriSurat;
use App\Enums\Role;
use App\Enums\StatusDisposisi;
use App\Enums\StatusKehadiran;
use App\Models\Disposisi;
use App\Models\Instruksi;
use App\Models\SuratMasuk;
use App\Models\Undangan;
use App\Models\UndanganPeserta;
use App\Models\User;
use App\Models\WaLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeruskanUndanganTest extends TestCase
{
    use RefreshDatabase;

    private function instruksiHadiri(): Instruksi
    {
        return Instruksi::firstOrCreate(
            ['nama_instruksi' => 'Hadiri/Wakili'],
            ['aktif' => true]
        );
    }

    public function test_penerusan_undangan_berhasil_membuat_disposisi_dan_undangan_peserta(): void
    {
        $hadiri = $this->instruksiHadiri();
        $arsiparis = User::factory()->create(['role' => Role::Arsiparis]);
        $kadis = User::factory()->create(['role' => Role::KepalaDinas]);
        $sekretaris = User::factory()->create(['role' => Role::Sekretaris]);
        $kabid = User::factory()->create(['role' => Role::KepalaBidang]);

        $surat = SuratMasuk::factory()->create([
            'kategori' => KategoriSurat::Undangan,
            'dicatat_oleh' => $arsiparis->id,
            'diteruskan_ke' => $kadis->id,
        ]);

        $undangan = Undangan::factory()->create([
            'surat_masuk_id' => $surat->id,
            'nama_acara' => 'Rapat Paripurna DPRD',
        ]);

        $disposisiSekre = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $sekretaris->id,
            'status' => StatusDisposisi::Diteruskan,
        ]);

        // Sekretaris meneruskan ke Kepala Bidang
        $response = $this->actingAs($sekretaris)->post(route('disposisi.teruskan.store', $disposisiSekre), [
            'kepada_user_id' => $kabid->id,
            'catatan_arahan' => 'Mohon hadir mewakili dinas.',
            'instruksi' => [$hadiri->id],
        ]);

        $response->assertRedirect(route('surat-masuk.disposisi', $surat));

        // 1. Disposisi anak terbentuk
        $this->assertDatabaseHas('disposisis', [
            'surat_masuk_id' => $surat->id,
            'parent_id' => $disposisiSekre->id,
            'dari_user_id' => $sekretaris->id,
            'kepada_user_id' => $kabid->id,
            'status' => StatusDisposisi::Diteruskan->value,
        ]);

        // 2. Peserta undangan otomatis bertambah dengan status menunggu_konfirmasi
        $this->assertDatabaseHas('undangan_pesertas', [
            'undangan_id' => $undangan->id,
            'user_id' => $kabid->id,
            'status_kehadiran' => StatusKehadiran::MenungguKonfirmasi->value,
        ]);

        // 3. Satu notifikasi WA tercatat di wa_logs untuk penerima
        $this->assertEquals(1, WaLog::where('user_id', $kabid->id)->count());
    }

    public function test_penerusan_undangan_idempoten_dan_tidak_ada_duplikasi_peserta(): void
    {
        $hadiri = $this->instruksiHadiri();
        $arsiparis = User::factory()->create(['role' => Role::Arsiparis]);
        $kadis = User::factory()->create(['role' => Role::KepalaDinas]);
        $sekretaris = User::factory()->create(['role' => Role::Sekretaris]);
        $kabid = User::factory()->create(['role' => Role::KepalaBidang]);

        $surat = SuratMasuk::factory()->create([
            'kategori' => KategoriSurat::Undangan,
            'dicatat_oleh' => $arsiparis->id,
            'diteruskan_ke' => $kadis->id,
        ]);

        $undangan = Undangan::factory()->create([
            'surat_masuk_id' => $surat->id,
        ]);

        // Kabid sudah terdaftar sebelumnya sebagai peserta undangan
        UndanganPeserta::create([
            'undangan_id' => $undangan->id,
            'user_id' => $kabid->id,
            'status_kehadiran' => StatusKehadiran::MenungguKonfirmasi,
        ]);

        $disposisiSekre = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $sekretaris->id,
            'status' => StatusDisposisi::Diteruskan,
        ]);

        // Diteruskan lagi oleh Sekretaris
        $this->actingAs($sekretaris)->post(route('disposisi.teruskan.store', $disposisiSekre), [
            'kepada_user_id' => $kabid->id,
            'instruksi' => [$hadiri->id],
        ])->assertRedirect();

        // Tidak boleh ada duplikasi peserta untuk kombinasi (undangan_id, user_id)
        $this->assertEquals(
            1,
            UndanganPeserta::where('undangan_id', $undangan->id)->where('user_id', $kabid->id)->count(),
            'Peserta undangan terduplikasi!'
        );
    }

    public function test_staf_ditolak_meneruskan_undangan(): void
    {
        $staf = User::factory()->create(['role' => Role::Staf]);
        $surat = SuratMasuk::factory()->create(['kategori' => KategoriSurat::Undangan]);
        $undangan = Undangan::factory()->create(['surat_masuk_id' => $surat->id]);

        $disposisiStaf = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'kepada_user_id' => $staf->id,
            'status' => StatusDisposisi::Diteruskan,
        ]);

        // Staf mencoba akses GET /staf/undangan/teruskan
        $this->actingAs($staf)
            ->get("/staf/undangan/teruskan/{$undangan->id}")
            ->assertForbidden();

        // Staf mencoba POST teruskan
        $this->actingAs($staf)
            ->post(route('disposisi.teruskan.store', $disposisiStaf), [
                'kepada_user_id' => User::factory()->create()->id,
            ])
            ->assertForbidden();
    }

    public function test_user_tanpa_node_ditolak_meneruskan_undangan(): void
    {
        $sekretaris = User::factory()->create(['role' => Role::Sekretaris]);
        $kabidTanpaNode = User::factory()->create(['role' => Role::KepalaBidang]);

        $surat = SuratMasuk::factory()->create(['kategori' => KategoriSurat::Undangan]);
        $undangan = Undangan::factory()->create(['surat_masuk_id' => $surat->id]);

        $disposisiSekre = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'kepada_user_id' => $sekretaris->id,
            'status' => StatusDisposisi::Diteruskan,
        ]);

        // User tanpa node mencoba akses rute teruskan undangan
        $this->actingAs($kabidTanpaNode)
            ->get("/kabid/undangan/teruskan/{$undangan->id}")
            ->assertForbidden();

        // User tanpa node mencoba POST teruskan node milik orang lain
        $this->actingAs($kabidTanpaNode)
            ->post(route('disposisi.teruskan.store', $disposisiSekre), [
                'kepada_user_id' => User::factory()->create()->id,
            ])
            ->assertForbidden();
    }

    public function test_rute_dummy_undangan_dan_laporan_telah_dihapus(): void
    {
        $kadis = User::factory()->create(['role' => Role::KepalaDinas]);

        // Rute dummy kirim-teruskan sudah tidak ada (404/405)
        $this->actingAs($kadis)
            ->post('/kadis/undangan/kirim-teruskan')
            ->assertNotFound();

        // Rute dummy laporan simpan sudah tidak ada
        $this->actingAs($kadis)
            ->post('/kadis/laporan/simpan')
            ->assertNotFound();

        // Rute dummy konfirmasi sudah tidak ada
        $this->actingAs($kadis)
            ->post('/kadis/undangan/konfirmasi')
            ->assertNotFound();
    }

    public function test_form_teruskan_undangan_memiliki_instruksi_hadiri_wakili_terpilih(): void
    {
        $hadiri = $this->instruksiHadiri();
        $kadis = User::factory()->create(['role' => Role::KepalaDinas]);
        $sekretaris = User::factory()->create(['role' => Role::Sekretaris]);

        $surat = SuratMasuk::factory()->create(['kategori' => KategoriSurat::Undangan]);
        $undangan = Undangan::factory()->create(['surat_masuk_id' => $surat->id]);

        $disposisi = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $sekretaris->id,
            'status' => StatusDisposisi::Diteruskan,
        ]);

        $response = $this->actingAs($sekretaris)->get("/sekre/undangan/teruskan/{$undangan->id}");

        $response->assertOk();
        $response->assertViewHas('defaultInstruksiIds', [$hadiri->id]);
        $this->assertMatchesRegularExpression('/name="instruksi\[\]"\s+value="'.$hadiri->id.'"\s+checked/', $response->getContent());
    }
}
