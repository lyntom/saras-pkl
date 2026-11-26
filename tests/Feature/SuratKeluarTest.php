<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Bidang;
use App\Models\SuratKeluar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SuratKeluarTest extends TestCase
{
    use RefreshDatabase;

    private function arsiparis(): User
    {
        return User::factory()->create(['role' => Role::Arsiparis]);
    }

    public function test_non_arsiparis_ditolak_403(): void
    {
        $kadis = User::factory()->create(['role' => Role::KepalaDinas]);

        $this->actingAs($kadis)
            ->get(route('surat-keluar.index'))
            ->assertForbidden();
    }

    public function test_arsiparis_bisa_registrasi_surat_keluar_dengan_nomor_manual(): void
    {
        Storage::fake('public');
        $arsiparis = $this->arsiparis();
        $bidang = Bidang::factory()->create(['kode_bidang' => 'KP']);

        $response = $this->actingAs($arsiparis)->post(route('surat-keluar.store'), [
            'nomor_surat' => '005/123/DISPERKIM/IX/2026',
            'tanggal_surat' => '2026-09-10',
            'instansi_tujuan' => 'Sekretariat Daerah',
            'perihal' => 'Permohonan data',
            'bidang_pembuat_id' => $bidang->id,
            'file_dokumen' => UploadedFile::fake()->create('final.pdf', 300, 'application/pdf'),
        ]);

        $response->assertRedirect(route('surat-keluar.index'));

        $surat = SuratKeluar::first();
        $this->assertNotNull($surat);
        $this->assertSame('005/123/DISPERKIM/IX/2026', $surat->nomor_surat);
        $this->assertSame($arsiparis->id, $surat->dibuat_oleh);
        Storage::disk('public')->assertExists($surat->file_dokumen);
    }

    public function test_nomor_surat_keluar_wajib_diisi(): void
    {
        $arsiparis = $this->arsiparis();
        $bidang = Bidang::factory()->create();

        $this->actingAs($arsiparis)->post(route('surat-keluar.store'), [
            'nomor_surat' => '',
            'tanggal_surat' => '2026-09-10',
            'instansi_tujuan' => 'Sekretariat Daerah',
            'perihal' => 'Perihal surat',
            'bidang_pembuat_id' => $bidang->id,
        ])->assertSessionHasErrors('nomor_surat');
    }

    public function test_nomor_surat_keluar_harus_unik(): void
    {
        $arsiparis = $this->arsiparis();
        $bidang = Bidang::factory()->create();

        SuratKeluar::factory()->create([
            'nomor_surat' => '005/999/DISPERKIM/2026',
        ]);

        $this->actingAs($arsiparis)->post(route('surat-keluar.store'), [
            'nomor_surat' => '005/999/DISPERKIM/2026',
            'tanggal_surat' => '2026-09-10',
            'instansi_tujuan' => 'Sekretariat Daerah',
            'perihal' => 'Perihal surat baru',
            'bidang_pembuat_id' => $bidang->id,
        ])->assertSessionHasErrors('nomor_surat');
    }

    public function test_update_surat_keluar_bisa_menggunakan_nomor_yang_sama_mengabaikan_diri_sendiri(): void
    {
        $arsiparis = $this->arsiparis();
        $bidang = Bidang::factory()->create();

        $surat = SuratKeluar::factory()->create([
            'nomor_surat' => '005/888/DISPERKIM/2026',
            'bidang_pembuat_id' => $bidang->id,
        ]);

        $this->actingAs($arsiparis)->put(route('surat-keluar.update', $surat), [
            'nomor_surat' => '005/888/DISPERKIM/2026',
            'tanggal_surat' => '2026-09-15',
            'instansi_tujuan' => 'Instansi Baru',
            'perihal' => 'Perihal Update',
            'bidang_pembuat_id' => $bidang->id,
        ])->assertRedirect(route('surat-keluar.index'));

        $this->assertSame('Instansi Baru', $surat->fresh()->instansi_tujuan);
    }

    public function test_update_surat_keluar_menolak_nomor_yang_sudah_digunakan_surat_lain(): void
    {
        $arsiparis = $this->arsiparis();
        $bidang = Bidang::factory()->create();

        $surat1 = SuratKeluar::factory()->create(['nomor_surat' => 'NOMOR-1']);
        $surat2 = SuratKeluar::factory()->create(['nomor_surat' => 'NOMOR-2']);

        $this->actingAs($arsiparis)->put(route('surat-keluar.update', $surat2), [
            'nomor_surat' => 'NOMOR-1',
            'tanggal_surat' => '2026-09-15',
            'instansi_tujuan' => 'Instansi Baru',
            'perihal' => 'Perihal Update',
            'bidang_pembuat_id' => $bidang->id,
        ])->assertSessionHasErrors('nomor_surat');
    }

    public function test_validasi_bidang_wajib(): void
    {
        $this->actingAs($this->arsiparis())
            ->post(route('surat-keluar.store'), [
                'tanggal_surat' => '2026-09-10',
                'instansi_tujuan' => 'Sekretariat Daerah',
                'perihal' => 'Tanpa bidang',
            ])
            ->assertSessionHasErrors('bidang_pembuat_id');
    }

    public function test_arsiparis_bisa_menghapus_surat_keluar(): void
    {
        $surat = SuratKeluar::factory()->create();

        $this->actingAs($this->arsiparis())
            ->delete(route('surat-keluar.destroy', $surat))
            ->assertRedirect(route('surat-keluar.index'));

        $this->assertDatabaseMissing('surat_keluars', ['id' => $surat->id]);
    }
}
