<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusDisposisi;
use App\Models\Disposisi;
use App\Models\LaporanDisposisi;
use App\Models\LaporanDisposisiFile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    // ---------- Helper ----------

    private function staf(): User
    {
        return User::factory()->create(['role' => Role::Staf]);
    }

    /** Node disposisi (akar) yang ditujukan ke $penerima; status awal: diteruskan. */
    private function disposisiUntuk(User $penerima): Disposisi
    {
        return Disposisi::factory()->create(['kepada_user_id' => $penerima->id]);
    }

    // ---------- Pengisian laporan (penerima node) ----------

    public function test_penerima_bisa_mengisi_laporan_dan_node_jadi_selesai(): void
    {
        Storage::fake('public');
        $staf = $this->staf();
        $disposisi = $this->disposisiUntuk($staf);

        $this->actingAs($staf)
            ->post(route('laporan.store', $disposisi), [
                'uraian_hasil' => 'Tugas telah dilaksanakan sesuai arahan.',
                'lampiran' => [UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf')],
            ])
            ->assertRedirect(route('surat-masuk.disposisi', $disposisi->surat_masuk_id))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('laporan_disposisis', [
            'disposisi_id' => $disposisi->id,
            'dilaporkan_oleh' => $staf->id,
            'uraian_hasil' => 'Tugas telah dilaksanakan sesuai arahan.',
        ]);

        // Berkas bukti tersimpan (nama asli dipakai sebagai keterangan).
        $this->assertDatabaseCount('laporan_disposisi_files', 1);
        $file = LaporanDisposisiFile::first();
        $this->assertSame('bukti.pdf', $file->keterangan);
        Storage::disk('public')->assertExists($file->file_path);

        // Inti Modul 4.6: node otomatis berstatus Selesai.
        $this->assertSame(StatusDisposisi::Selesai, $disposisi->fresh()->status);
    }

    public function test_bisa_melampirkan_lebih_dari_satu_berkas(): void
    {
        Storage::fake('public');
        $staf = $this->staf();
        $disposisi = $this->disposisiUntuk($staf);

        $this->actingAs($staf)
            ->post(route('laporan.store', $disposisi), [
                'uraian_hasil' => 'Terlampir dua dokumen bukti.',
                'lampiran' => [
                    UploadedFile::fake()->create('nota-dinas.pdf', 80, 'application/pdf'),
                    UploadedFile::fake()->create('dokumentasi.pdf', 120, 'application/pdf'),
                ],
            ])
            ->assertRedirect(route('surat-masuk.disposisi', $disposisi->surat_masuk_id));

        $this->assertDatabaseCount('laporan_disposisi_files', 2);
    }

    public function test_bisa_upload_lampiran_menggunakan_nama_field_files_dan_isi_laporan(): void
    {
        Storage::fake('public');
        $staf = $this->staf();
        $disposisi = $this->disposisiUntuk($staf);

        $this->actingAs($staf)
            ->post(route('laporan.store', $disposisi), [
                'isi_laporan' => 'Laporan dikirim dari form blade standar.',
                'files' => [
                    UploadedFile::fake()->create('laporan-kegiatan.pdf', 150, 'application/pdf'),
                ],
            ])
            ->assertRedirect(route('surat-masuk.disposisi', $disposisi->surat_masuk_id));

        $this->assertDatabaseHas('laporan_disposisis', [
            'disposisi_id' => $disposisi->id,
            'dilaporkan_oleh' => $staf->id,
            'uraian_hasil' => 'Laporan dikirim dari form blade standar.',
        ]);

        $this->assertDatabaseCount('laporan_disposisi_files', 1);
        $file = LaporanDisposisiFile::first();
        $this->assertSame('laporan-kegiatan.pdf', $file->keterangan);
        Storage::disk('public')->assertExists($file->file_path);
        $this->assertSame(StatusDisposisi::Selesai, $disposisi->fresh()->status);
    }

    public function test_laporan_boleh_tanpa_lampiran(): void
    {
        $staf = $this->staf();
        $disposisi = $this->disposisiUntuk($staf);

        $this->actingAs($staf)
            ->post(route('laporan.store', $disposisi), [
                'uraian_hasil' => 'Sudah dikoordinasikan secara lisan, tanpa berkas.',
            ])
            ->assertRedirect(route('surat-masuk.disposisi', $disposisi->surat_masuk_id));

        $this->assertDatabaseCount('laporan_disposisis', 1);
        $this->assertDatabaseCount('laporan_disposisi_files', 0);
        $this->assertSame(StatusDisposisi::Selesai, $disposisi->fresh()->status);
    }

    // ---------- Validasi ----------

    public function test_uraian_hasil_wajib_diisi(): void
    {
        $staf = $this->staf();
        $disposisi = $this->disposisiUntuk($staf);

        $this->actingAs($staf)
            ->post(route('laporan.store', $disposisi), ['uraian_hasil' => ''])
            ->assertSessionHasErrors('uraian_hasil');

        $this->assertDatabaseCount('laporan_disposisis', 0);
        // Status node tidak berubah karena laporan gagal disimpan.
        $this->assertSame(StatusDisposisi::Diteruskan, $disposisi->fresh()->status);
    }

    public function test_lampiran_format_ilegal_ditolak(): void
    {
        Storage::fake('public');
        $staf = $this->staf();
        $disposisi = $this->disposisiUntuk($staf);

        $this->actingAs($staf)
            ->post(route('laporan.store', $disposisi), [
                'uraian_hasil' => 'Bukti salah format.',
                'lampiran' => [UploadedFile::fake()->create('malware.exe', 100, 'application/x-msdownload')],
            ])
            ->assertSessionHasErrors('lampiran.0');

        $this->assertDatabaseCount('laporan_disposisis', 0);
    }

    public function test_bisa_upload_lampiran_foto(): void
    {
        Storage::fake('public');
        $staf = $this->staf();
        $disposisi = $this->disposisiUntuk($staf);

        $this->actingAs($staf)
            ->post(route('laporan.store', $disposisi), [
                'uraian_hasil' => 'Bukti foto kegiatan di lapangan.',
                'lampiran' => [UploadedFile::fake()->image('foto_lapangan.jpg')],
            ])
            ->assertRedirect(route('surat-masuk.disposisi', $disposisi->surat_masuk_id));

        $this->assertDatabaseCount('laporan_disposisi_files', 1);
        $file = LaporanDisposisiFile::first();
        $this->assertSame('foto_lapangan.jpg', $file->keterangan);
        $this->assertTrue($file->isImage());
    }

    public function test_lampiran_maksimal_5mb(): void
    {
        Storage::fake('public');
        $staf = $this->staf();
        $disposisi = $this->disposisiUntuk($staf);

        // 6000 KB > batas 5120 KB.
        $this->actingAs($staf)
            ->post(route('laporan.store', $disposisi), [
                'uraian_hasil' => 'Berkas terlalu besar.',
                'lampiran' => [UploadedFile::fake()->create('besar.pdf', 6000, 'application/pdf')],
            ])
            ->assertSessionHasErrors('lampiran.0');

        $this->assertDatabaseCount('laporan_disposisis', 0);
    }

    // ---------- Otorisasi ----------

    public function test_non_penerima_tidak_bisa_mengisi_laporan(): void
    {
        $staf = $this->staf();
        $orangLain = $this->staf();
        $disposisi = $this->disposisiUntuk($staf);

        $this->actingAs($orangLain)
            ->get(route('laporan.create', $disposisi))
            ->assertForbidden();

        $this->actingAs($orangLain)
            ->post(route('laporan.store', $disposisi), ['uraian_hasil' => 'Bukan tugas saya.'])
            ->assertForbidden();

        $this->assertDatabaseCount('laporan_disposisis', 0);
        $this->assertSame(StatusDisposisi::Diteruskan, $disposisi->fresh()->status);
    }

    public function test_tidak_bisa_lapor_setelah_node_selesai(): void
    {
        $staf = $this->staf();
        $disposisi = $this->disposisiUntuk($staf);

        // Laporan pertama → node jadi Selesai.
        $this->actingAs($staf)
            ->post(route('laporan.store', $disposisi), ['uraian_hasil' => 'Laporan pertama.']);
        $this->assertSame(StatusDisposisi::Selesai, $disposisi->fresh()->status);

        // Node Selesai → policy 'lapor' menutup akses form maupun submit.
        $this->actingAs($staf)
            ->get(route('laporan.create', $disposisi))
            ->assertForbidden();
        $this->actingAs($staf)
            ->post(route('laporan.store', $disposisi), ['uraian_hasil' => 'Laporan kedua.'])
            ->assertForbidden();

        $this->assertDatabaseCount('laporan_disposisis', 1);
    }

    public function test_penjaga_mencegah_laporan_ganda(): void
    {
        $staf = $this->staf();
        $disposisi = $this->disposisiUntuk($staf);

        // Manufaktur kondisi tak lazim: laporan sudah ada tapi status belum Selesai.
        // Policy lolos (status masih diteruskan), penjaga controller yang menahan.
        LaporanDisposisi::factory()->create([
            'disposisi_id' => $disposisi->id,
            'dilaporkan_oleh' => $staf->id,
        ]);

        $this->actingAs($staf)
            ->post(route('laporan.store', $disposisi), ['uraian_hasil' => 'Laporan dobel.'])
            ->assertRedirect(route('surat-masuk.disposisi', $disposisi->surat_masuk_id))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('laporan_disposisis', 1); // tidak bertambah
    }

    // ---------- Pimpinan membaca laporan ----------

    public function test_pimpinan_bisa_membaca_laporan_di_pohon_disposisi(): void
    {
        $kadis = User::factory()->create(['role' => Role::KepalaDinas]);
        $staf = $this->staf();

        // Node akar: Kadis → Staf. Kadis terlibat sebagai pengirim → boleh lihat pohon.
        $disposisi = Disposisi::factory()->create([
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $staf->id,
        ]);
        LaporanDisposisi::factory()->create([
            'disposisi_id' => $disposisi->id,
            'dilaporkan_oleh' => $staf->id,
            'uraian_hasil' => 'Kajian teknis rampung dan siap ditindaklanjuti.',
        ]);

        $this->actingAs($kadis)
            ->get(route('surat-masuk.disposisi', $disposisi->surat_masuk_id))
            ->assertOk()
            ->assertSee('Kajian teknis rampung dan siap ditindaklanjuti.');
    }

    public function test_lampiran_gagal_upload_tidak_dibuang_saat_ada_file_valid(): void
    {
        Storage::fake('public');
        $staf = User::factory()->create(['role' => Role::Staf]);
        $node = Disposisi::factory()->create(['kepada_user_id' => $staf->id]);
        $file = UploadedFile::fake()->create('gagal.pdf', 1, 'application/pdf');
        $gagal = new UploadedFile($file->getPathname(), 'gagal.pdf', 'application/pdf', UPLOAD_ERR_PARTIAL, true);

        $this->actingAs($staf)->post(route('laporan.store', $node), [
            'uraian_hasil' => 'Laporan dengan lampiran yang belum lengkap.',
            'lampiran' => [UploadedFile::fake()->create('valid.pdf', 1, 'application/pdf'), $gagal],
        ])->assertSessionHasErrors('lampiran.1');

        $this->assertDatabaseCount('laporan_disposisis', 0);
    }

    public function test_route_laporan_lama_memilih_tugas_aktif_saat_tugas_terbaru_selesai(): void
    {
        $staf = User::factory()->create(['role' => Role::Staf]);
        $aktif = Disposisi::factory()->create(['kepada_user_id' => $staf->id, 'tanggal_disposisi' => now()->subDay()]);
        Disposisi::factory()->create(['kepada_user_id' => $staf->id, 'status' => StatusDisposisi::Selesai, 'tanggal_disposisi' => now()]);

        $this->actingAs($staf)->post('/staf/laporan/store', ['uraian_hasil' => 'Tugas aktif dilaporkan.'])
            ->assertRedirect(route('surat-masuk.disposisi', $aktif->surat_masuk_id));
        $this->assertDatabaseHas('laporan_disposisis', ['disposisi_id' => $aktif->id]);
    }
}
