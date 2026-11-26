<?php

namespace Tests\Feature;

use App\Enums\KategoriSurat;
use App\Enums\Role;
use App\Enums\StatusSurat;
use App\Enums\StatusUser;
use App\Jobs\KirimNotifikasiWa;
use App\Models\Disposisi;
use App\Models\SuratMasuk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SuratMasukTest extends TestCase
{
    use RefreshDatabase;

    private function arsiparis(): User
    {
        return User::factory()->create(['role' => Role::Arsiparis]);
    }

    public function test_arsiparis_bisa_lihat_daftar_surat_masuk(): void
    {
        SuratMasuk::factory()->count(3)->create();

        $this->actingAs($this->arsiparis())
            ->get(route('surat-masuk.index'))
            ->assertOk()
            ->assertViewIs('arsiparis.surat-masuk');
    }

    public function test_non_arsiparis_ditolak_403(): void
    {
        $staf = User::factory()->create(['role' => Role::Staf]);

        $this->actingAs($staf)
            ->get(route('surat-masuk.index'))
            ->assertForbidden();
    }

    public function test_arsiparis_bisa_menyimpan_surat_masuk_dengan_pdf(): void
    {
        Storage::fake('public');
        $arsiparis = $this->arsiparis();

        $response = $this->actingAs($arsiparis)->post(route('surat-masuk.store'), [
            'nomor_surat_asal' => '005/UND/2026',
            'tanggal_surat' => '2026-09-01',
            'tanggal_diterima' => '2026-09-02',
            'asal_instansi' => 'Pemkot Samarinda',
            'perihal' => 'Undangan rapat koordinasi',
            'kategori' => KategoriSurat::Umum->value,
            'file_scan' => UploadedFile::fake()->create('surat.pdf', 200, 'application/pdf'),
        ]);

        $response->assertRedirect(route('surat-masuk.index'));

        $this->assertDatabaseHas('surat_masuks', [
            'nomor_surat_asal' => '005/UND/2026',
            'dicatat_oleh' => $arsiparis->id,
            'status' => StatusSurat::Baru->value,
        ]);

        $surat = SuratMasuk::first();
        $this->assertNotNull($surat->file_scan);
        Storage::disk('public')->assertExists($surat->file_scan);
    }

    public function test_upload_non_pdf_ditolak(): void
    {
        Storage::fake('public');

        $this->actingAs($this->arsiparis())
            ->post(route('surat-masuk.store'), [
                'nomor_surat_asal' => '006/UND/2026',
                'tanggal_surat' => '2026-09-01',
                'tanggal_diterima' => '2026-09-02',
                'asal_instansi' => 'Pemkot Samarinda',
                'perihal' => 'Perihal contoh',
                'kategori' => KategoriSurat::Umum->value,
                'file_scan' => UploadedFile::fake()->image('foto.jpg'),
            ])
            ->assertSessionHasErrors('file_scan');

        $this->assertDatabaseCount('surat_masuks', 0);
    }

    public function test_tanggal_diterima_sebelum_tanggal_surat_ditolak(): void
    {
        $this->actingAs($this->arsiparis())
            ->post(route('surat-masuk.store'), [
                'nomor_surat_asal' => '007/UND/2026',
                'tanggal_surat' => '2026-09-10',
                'tanggal_diterima' => '2026-09-01',
                'asal_instansi' => 'Pemkot Samarinda',
                'perihal' => 'Perihal contoh',
                'kategori' => KategoriSurat::Umum->value,
            ])
            ->assertSessionHasErrors('tanggal_diterima');
    }

    public function test_arsiparis_bisa_memperbarui_surat_masuk(): void
    {
        $surat = SuratMasuk::factory()->create(['perihal' => 'Lama']);

        $this->actingAs($this->arsiparis())
            ->put(route('surat-masuk.update', $surat), [
                'nomor_surat_asal' => $surat->nomor_surat_asal,
                'tanggal_surat' => $surat->tanggal_surat->format('Y-m-d'),
                'tanggal_diterima' => $surat->tanggal_diterima->format('Y-m-d'),
                'asal_instansi' => $surat->asal_instansi,
                'perihal' => 'Perihal baru',
                'kategori' => KategoriSurat::Umum->value,
            ])
            ->assertRedirect(route('surat-masuk.show', $surat));

        $this->assertSame('Perihal baru', $surat->fresh()->perihal);
    }

    public function test_arsiparis_bisa_menghapus_surat_masuk(): void
    {
        $surat = SuratMasuk::factory()->create();

        $this->actingAs($this->arsiparis())
            ->delete(route('surat-masuk.destroy', $surat))
            ->assertRedirect(route('surat-masuk.index'));

        $this->assertDatabaseMissing('surat_masuks', ['id' => $surat->id]);
    }

    public function test_surat_yang_sudah_punya_disposisi_tidak_bisa_dihapus(): void
    {
        // Pohon disposisi berjenjang: node akar punya anak → parent_id RESTRICT.
        // Menghapus surat akan menabrak constraint FK, jadi harus ditolak lebih awal.
        $surat = SuratMasuk::factory()->create();
        $akar = Disposisi::factory()->create(['surat_masuk_id' => $surat->id]);
        Disposisi::factory()->anakDari($akar)->create();

        $this->actingAs($this->arsiparis())
            ->delete(route('surat-masuk.destroy', $surat))
            ->assertRedirect(route('surat-masuk.index'))
            ->assertSessionHas('error');

        // Surat & seluruh pohon disposisinya tetap utuh.
        $this->assertDatabaseHas('surat_masuks', ['id' => $surat->id]);
        $this->assertSame(2, Disposisi::count());
    }

    public function test_diteruskan_ke_selain_kepala_dinas_ditolak(): void
    {
        // Nilai diarahkan ke Staf (bukan Kadis) → ditolak, agar surat tidak
        // pernah nyangkut tanpa ada yang bisa membuat disposisi awal.
        $staf = User::factory()->create(['role' => Role::Staf]);

        $this->actingAs($this->arsiparis())
            ->post(route('surat-masuk.store'), [
                'nomor_surat_asal' => '008/UND/2026',
                'tanggal_surat' => '2026-09-01',
                'tanggal_diterima' => '2026-09-02',
                'asal_instansi' => 'Pemkot Samarinda',
                'perihal' => 'Perihal contoh',
                'kategori' => KategoriSurat::Umum->value,
                'diteruskan_ke' => $staf->id,
            ])
            ->assertSessionHasErrors('diteruskan_ke');

        $this->assertDatabaseCount('surat_masuks', 0);
    }

    public function test_arsiparis_bisa_buka_form_tambah_dan_simpan_surat_masuk(): void
    {
        Storage::fake('public');
        $arsiparis = $this->arsiparis();

        // 1. Login sebagai arsiparis dan buka form tambah
        $this->actingAs($arsiparis)
            ->get('/arsiparis/surat-masuk/tambah')
            ->assertOk()
            ->assertSee(route('surat-masuk.store'));

        // 2. Kirim data valid
        $response = $this->actingAs($arsiparis)
            ->post(route('surat-masuk.store'), [
                'nomor_surat_asal' => '009/SM/2026',
                'tanggal_surat' => '2026-09-01',
                'tanggal_diterima' => '2026-09-02',
                'asal_instansi' => 'Bappeda Kota Samarinda',
                'perihal' => 'Rakor Pembangunan Kota Samarinda',
                'kategori' => KategoriSurat::Umum->value,
                'file_scan' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
            ]);

        // 3. Harus redirect dan surat tersimpan
        $response->assertRedirect();
        $this->assertDatabaseHas('surat_masuks', [
            'nomor_surat_asal' => '009/SM/2026',
            'asal_instansi' => 'Bappeda Kota Samarinda',
            'dicatat_oleh' => $arsiparis->id,
        ]);
    }

    public function test_arsiparis_bisa_simpan_surat_masuk_lewat_rute_legacy_arsiparis(): void
    {
        $arsiparis = $this->arsiparis();

        $response = $this->actingAs($arsiparis)
            ->post('/arsiparis/surat-masuk/store', [
                'nomor_surat_asal' => '010/SM/2026',
                'tanggal_surat' => '2026-09-01',
                'tanggal_diterima' => '2026-09-02',
                'asal_instansi' => 'Disdik Samarinda',
                'perihal' => 'Koordinasi Fasilitas Sekolah',
                'kategori' => KategoriSurat::Umum->value,
            ]);

        $response->assertRedirect('/arsiparis/surat-masuk');
        $this->assertDatabaseHas('surat_masuks', [
            'nomor_surat_asal' => '010/SM/2026',
        ]);
    }

    public function test_surat_masuk_tidak_bisa_diteruskan_ke_kadis_nonaktif(): void
    {
        $kadis = User::factory()->create(['role' => Role::KepalaDinas, 'status' => StatusUser::Nonaktif]);
        $surat = SuratMasuk::factory()->create();

        $this->actingAs(User::factory()->create(['role' => Role::Arsiparis]))
            ->put(route('surat-masuk.update', $surat), $this->suratPayload($surat) + ['diteruskan_ke' => $kadis->id])
            ->assertSessionHasErrors('diteruskan_ke');
    }

    public function test_penunjukan_kadis_saat_edit_mengirim_notifikasi_tanpa_duplikasi(): void
    {
        Bus::fake([KirimNotifikasiWa::class]);
        $kadis = User::factory()->create(['role' => Role::KepalaDinas]);
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => null]);
        $payload = $this->suratPayload($surat) + ['diteruskan_ke' => $kadis->id];
        $this->actingAs(User::factory()->create(['role' => Role::Arsiparis]));

        $this->put(route('surat-masuk.update', $surat), $payload)->assertSessionHasNoErrors();
        $this->put(route('surat-masuk.update', $surat), $payload)->assertSessionHasNoErrors();
        Bus::assertDispatchedTimes(KirimNotifikasiWa::class, 1);
    }

    public function test_edit_tanpa_kategori_mempertahankan_kategori_surat_lama(): void
    {
        $surat = SuratMasuk::factory()->create(['kategori' => KategoriSurat::Undangan]);
        $this->actingAs(User::factory()->create(['role' => Role::Admin]))
            ->put(route('surat-masuk.update', $surat), $this->suratPayload($surat))
            ->assertSessionHasNoErrors();

        $this->assertSame(KategoriSurat::Undangan, $surat->fresh()->kategori);
    }

    private function suratPayload(SuratMasuk $surat): array
    {
        return [
            'nomor_surat_asal' => $surat->nomor_surat_asal,
            'tanggal_surat' => $surat->tanggal_surat->toDateString(),
            'tanggal_diterima' => $surat->tanggal_diterima->toDateString(),
            'asal_instansi' => $surat->asal_instansi,
            'perihal' => $surat->perihal,
        ];
    }
}
