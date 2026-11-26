<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\SifatSurat;
use App\Enums\StatusDisposisi;
use App\Models\Disposisi;
use App\Models\LaporanDisposisi;
use App\Models\LaporanDisposisiFile;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\Undangan;
use App\Models\UndanganPeserta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DokumenAksesTest extends TestCase
{
    use RefreshDatabase;

    private function user(Role $role = Role::Arsiparis): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $suratMasuk = SuratMasuk::factory()->create(['file_scan' => 'surat-masuk/test.pdf']);

        $this->get(route('dokumen.surat-masuk', $suratMasuk))
            ->assertRedirect(route('login'));
    }

    public function test_user_dapat_melihat_file_surat_masuk_secara_inline(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->create('agenda-surat.pdf', 100, 'application/pdf');
        $path = $file->store('surat-masuk', 'public');

        $suratMasuk = SuratMasuk::factory()->create(['file_scan' => $path]);
        $user = $this->user(Role::Arsiparis);

        $response = $this->actingAs($user)
            ->get(route('dokumen.surat-masuk', $suratMasuk));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('inline', (string) $response->headers->get('content-disposition'));
    }

    public function test_user_dapat_mengunduh_file_surat_masuk(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->create('agenda-surat.pdf', 100, 'application/pdf');
        $path = $file->store('surat-masuk', 'public');

        $user = $this->user(Role::KepalaDinas);
        $suratMasuk = SuratMasuk::factory()->create([
            'file_scan' => $path,
            'diteruskan_ke' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->get(route('dokumen.surat-masuk', $suratMasuk).'?download=1');

        $response->assertOk();
        $this->assertStringContainsString('attachment', (string) $response->headers->get('content-disposition'));
    }

    public function test_user_tidak_terlibat_ditolak_403_membuka_dokumen_surat_masuk(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->create('rahasia.pdf', 100, 'application/pdf');
        $path = $file->store('surat-masuk', 'public');

        $suratMasuk = SuratMasuk::factory()->create(['file_scan' => $path]);
        $userAsing = $this->user(Role::Staf);

        $this->actingAs($userAsing)
            ->get(route('dokumen.surat-masuk', $suratMasuk))
            ->assertForbidden();
    }

    public function test_user_dalam_rantai_disposisi_bisa_membuka_dokumen_surat_masuk(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->create('disposisi.pdf', 100, 'application/pdf');
        $path = $file->store('surat-masuk', 'public');

        $suratMasuk = SuratMasuk::factory()->create(['file_scan' => $path]);
        $staf = $this->user(Role::Staf);

        Disposisi::factory()->create([
            'surat_masuk_id' => $suratMasuk->id,
            'kepada_user_id' => $staf->id,
        ]);

        $this->actingAs($staf)
            ->get(route('dokumen.surat-masuk', $suratMasuk))
            ->assertOk();
    }

    public function test_peserta_undangan_bisa_membuka_dokumen_surat_masuk(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->create('undangan.pdf', 100, 'application/pdf');
        $path = $file->store('surat-masuk', 'public');

        $suratMasuk = SuratMasuk::factory()->create(['file_scan' => $path]);
        $undangan = Undangan::factory()->create(['surat_masuk_id' => $suratMasuk->id]);
        $peserta = $this->user(Role::KepalaBidang);

        UndanganPeserta::create([
            'undangan_id' => $undangan->id,
            'user_id' => $peserta->id,
        ]);

        $this->actingAs($peserta)
            ->get(route('dokumen.surat-masuk', $suratMasuk))
            ->assertOk();
    }

    public function test_admin_dan_arsiparis_selalu_bisa_membuka_dokumen(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->create('arsip.pdf', 100, 'application/pdf');
        $path = $file->store('surat-masuk', 'public');

        $suratMasuk = SuratMasuk::factory()->create(['file_scan' => $path]);

        $admin = $this->user(Role::Admin);
        $arsiparis = $this->user(Role::Arsiparis);

        $this->actingAs($admin)
            ->get(route('dokumen.surat-masuk', $suratMasuk))
            ->assertOk();

        $this->actingAs($arsiparis)
            ->get(route('dokumen.surat-masuk', $suratMasuk))
            ->assertOk();
    }

    public function test_surat_masuk_accessor_file_surat_kompatibel_dengan_file_scan(): void
    {
        $suratMasuk = SuratMasuk::factory()->create(['file_scan' => 'surat-masuk/doc.pdf']);

        $this->assertSame('surat-masuk/doc.pdf', $suratMasuk->file_surat);
        $this->assertTrue($suratMasuk->hasFile());
        $this->assertStringContainsString('/dokumen/surat-masuk', (string) $suratMasuk->file_url);
    }

    public function test_user_dapat_melihat_file_surat_keluar(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->create('surat-tugas.pdf', 120, 'application/pdf');
        $path = $file->store('surat-keluar', 'public');

        $suratKeluar = SuratKeluar::factory()->create(['file_dokumen' => $path]);
        $user = $this->user(Role::Sekretaris);

        $response = $this->actingAs($user)
            ->get(route('dokumen.surat-keluar', $suratKeluar));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_user_dapat_melihat_dan_mengunduh_file_laporan_disposisi(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->create('bukti-lapangan.pdf', 200, 'application/pdf');
        $path = $file->store('laporan-disposisi', 'public');

        $staf = $this->user(Role::Staf);
        $disposisi = Disposisi::factory()->create(['kepada_user_id' => $staf->id]);
        $laporan = LaporanDisposisi::factory()->create([
            'disposisi_id' => $disposisi->id,
            'dilaporkan_oleh' => $staf->id,
        ]);
        $laporanFile = LaporanDisposisiFile::factory()->create([
            'laporan_disposisi_id' => $laporan->id,
            'file_path' => $path,
            'keterangan' => 'bukti-lapangan.pdf',
        ]);

        // Cek inline view
        $responseInline = $this->actingAs($staf)
            ->get(route('dokumen.laporan-file', $laporanFile));
        $responseInline->assertOk();

        // Cek download
        $responseDownload = $this->actingAs($staf)
            ->get(route('dokumen.laporan-file', $laporanFile).'?download=1');
        $responseDownload->assertOk();
        $this->assertStringContainsString('attachment', (string) $responseDownload->headers->get('content-disposition'));
    }

    public function test_user_dapat_melihat_dan_mengunduh_foto_lampiran_laporan(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->image('dokumentasi.png');
        $path = $file->store('laporan-disposisi', 'public');

        $staf = $this->user(Role::Staf);
        $disposisi = Disposisi::factory()->create(['kepada_user_id' => $staf->id]);
        $laporan = LaporanDisposisi::factory()->create([
            'disposisi_id' => $disposisi->id,
            'dilaporkan_oleh' => $staf->id,
        ]);
        $laporanFile = LaporanDisposisiFile::factory()->create([
            'laporan_disposisi_id' => $laporan->id,
            'file_path' => $path,
            'keterangan' => 'dokumentasi.png',
        ]);

        $this->assertTrue($laporanFile->isImage());
        $this->assertFalse($laporanFile->isPdf());

        $response = $this->actingAs($staf)
            ->get(route('dokumen.laporan-file', $laporanFile));

        $response->assertOk();
        $response->assertHeader('content-type', 'image/png');
    }

    public function test_staf_dapat_melihat_laporan_dan_file_pada_halaman_tugas(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->image('kegiatan.jpg');
        $path = $file->store('laporan-disposisi', 'public');

        $staf = $this->user(Role::Staf);
        $disposisi = Disposisi::factory()->create([
            'kepada_user_id' => $staf->id,
            'status' => StatusDisposisi::Selesai,
        ]);
        $laporan = LaporanDisposisi::factory()->create([
            'disposisi_id' => $disposisi->id,
            'dilaporkan_oleh' => $staf->id,
            'uraian_hasil' => 'Uraian tugas yang berhasil dilaporkan oleh staf.',
        ]);
        $laporanFile = LaporanDisposisiFile::factory()->create([
            'laporan_disposisi_id' => $laporan->id,
            'file_path' => $path,
            'keterangan' => 'kegiatan.jpg',
        ]);

        $response = $this->actingAs($staf)->get('/staf/tugas');

        $response->assertOk();
        $response->assertSee('Uraian tugas yang berhasil dilaporkan oleh staf.');
        $response->assertSee('kegiatan.jpg');
        $response->assertSee(route('dokumen.laporan-file', $laporanFile));
    }

    public function test_storage_fallback_dapat_melayani_berkas(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->create('dokumen-umum.pdf', 50, 'application/pdf');
        $path = $file->storeAs('surat-masuk', 'dokumen-umum.pdf', 'public');

        $user = $this->user(Role::Admin);

        $response = $this->actingAs($user)
            ->get('/storage/surat-masuk/dokumen-umum.pdf');

        $response->assertOk();
    }

    public function test_fallback_surat_rahasia_menolak_pengguna_tak_terlibat(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('surat-masuk/rahasia.pdf', 'dokumen rahasia');
        SuratMasuk::factory()->create([
            'file_scan' => 'surat-masuk/rahasia.pdf',
            'sifat_surat' => SifatSurat::Rahasia,
        ]);

        $this->actingAs(User::factory()->create(['role' => Role::Staf]))
            ->get('/storage/surat-masuk/rahasia.pdf')->assertForbidden();
    }

    public function test_fallback_surat_mengizinkan_peserta_undangan(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('surat-masuk/undangan.pdf', 'dokumen');
        $surat = SuratMasuk::factory()->create(['file_scan' => 'surat-masuk/undangan.pdf']);
        $undangan = Undangan::factory()->create(['surat_masuk_id' => $surat->id]);
        $peserta = User::factory()->create(['role' => Role::Staf]);
        UndanganPeserta::factory()->create(['undangan_id' => $undangan->id, 'user_id' => $peserta->id]);

        $this->actingAs($peserta)->get('/storage/surat-masuk/undangan.pdf?download=1')
            ->assertOk()->assertHeader('content-disposition', 'attachment; filename=undangan.pdf');
    }

    public function test_fallback_laporan_menolak_pengguna_tak_terlibat(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('laporan-disposisi/bukti.pdf', 'bukti');
        LaporanDisposisiFile::factory()->create(['file_path' => '/storage/laporan-disposisi/bukti.pdf']);

        $this->actingAs(User::factory()->create(['role' => Role::Staf]))
            ->get('/storage/laporan-disposisi/bukti.pdf')->assertForbidden();
    }

    public function test_fallback_tidak_melayani_folder_sembarang(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('internal/data.txt', 'internal');

        $this->actingAs(User::factory()->create(['role' => Role::Admin]))
            ->get('/storage/internal/data.txt')->assertNotFound();
    }

    public function test_fallback_tidak_mengubah_path_traversal_menjadi_berkas_valid(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('surat-masuk/rahasia.pdf', 'dokumen');

        $this->actingAs(User::factory()->create(['role' => Role::Admin]))
            ->get('/storage/surat-masuk/..rahasia.pdf')->assertNotFound();
    }
}
