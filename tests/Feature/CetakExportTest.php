<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Bidang;
use App\Models\Disposisi;
use App\Models\Instruksi;
use App\Models\LaporanDisposisi;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

/**
 * Uji modul Cetak & Export (Fase 7 / PRD Modul 4.8).
 *
 * Cakupan:
 *  - Cetak lembar disposisi ke PDF (isi + otorisasi 'cetak').
 *  - Export rekap surat masuk/keluar: Excel (di-fake) & PDF, dengan filter
 *    periode bulan/tahun, dibatasi Arsiparis (gate 'kelola-surat').
 *
 * Catatan: response PDF diverifikasi lewat header Content-Type application/pdf
 * (dompdf stream/download). Export Excel diverifikasi lewat Excel::fake() +
 * assertDownloaded agar tak benar-benar menulis file & tetap cepat.
 */
class CetakExportTest extends TestCase
{
    use RefreshDatabase;

    // ---------- Helper ----------

    private function arsiparis(): User
    {
        return User::factory()->create(['role' => Role::Arsiparis]);
    }

    private function kadis(): User
    {
        return User::factory()->create(['role' => Role::KepalaDinas]);
    }

    private function sekretaris(): User
    {
        return User::factory()->create(['role' => Role::Sekretaris]);
    }

    // ---------- Cetak lembar disposisi (PDF) ----------

    public function test_pihak_terlibat_bisa_cetak_lembar_disposisi_pdf(): void
    {
        $kadis = $this->kadis();
        $sekretaris = $this->sekretaris();
        $instruksi = Instruksi::factory()->count(2)->create();
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);
        $disposisi = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $sekretaris->id,
        ]);
        $disposisi->instruksis()->attach($instruksi->pluck('id')->all());

        $response = $this->actingAs($kadis)->get(route('disposisi.cetak', $disposisi));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
    }

    public function test_pihak_tak_terlibat_tidak_bisa_cetak_lembar_disposisi(): void
    {
        $kadis = $this->kadis();
        $sekretaris = $this->sekretaris();
        $orangLain = $this->sekretaris();
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);
        $disposisi = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $sekretaris->id,
        ]);

        $this->actingAs($orangLain)
            ->get(route('disposisi.cetak', $disposisi))
            ->assertForbidden();
    }

    public function test_arsiparis_bisa_cetak_lembar_disposisi_dengan_laporan(): void
    {
        $arsiparis = $this->arsiparis();
        $kadis = $this->kadis();
        $sekretaris = $this->sekretaris();
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);
        $disposisi = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $sekretaris->id,
        ]);
        // Laporan hasil menempel pada node → blok "Hasil Disposisi" ikut dirender.
        LaporanDisposisi::factory()->create([
            'disposisi_id' => $disposisi->id,
            'dilaporkan_oleh' => $sekretaris->id,
        ]);

        $response = $this->actingAs($arsiparis)->get(route('disposisi.cetak', $disposisi));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
    }

    // ---------- Export rekap surat masuk ----------

    public function test_arsiparis_bisa_export_rekap_surat_masuk_excel(): void
    {
        Excel::fake();
        SuratMasuk::factory()->count(3)->create();

        $this->actingAs($this->arsiparis())
            ->get(route('rekap.surat-masuk', ['format' => 'excel']))
            ->assertOk();

        Excel::assertDownloaded('rekap-surat-masuk.xlsx');
    }

    public function test_arsiparis_bisa_export_rekap_surat_masuk_pdf_dengan_periode(): void
    {
        SuratMasuk::factory()->create(['tanggal_diterima' => '2026-09-15']);

        $response = $this->actingAs($this->arsiparis())
            ->get(route('rekap.surat-masuk', ['format' => 'pdf', 'bulan' => 9, 'tahun' => 2026]));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
        // Nama file rekap menyertakan periode.
        $this->assertStringContainsString('rekap-surat-masuk-09-2026.pdf', (string) $response->headers->get('content-disposition'));
    }

    public function test_non_arsiparis_tidak_bisa_export_rekap_surat_masuk(): void
    {
        $this->actingAs($this->sekretaris())
            ->get(route('rekap.surat-masuk'))
            ->assertForbidden();
    }

    // ---------- Export rekap surat keluar ----------

    public function test_arsiparis_bisa_export_rekap_surat_keluar_excel(): void
    {
        Excel::fake();
        SuratKeluar::factory()->count(2)->create();

        $this->actingAs($this->arsiparis())
            ->get(route('rekap.surat-keluar', ['format' => 'excel']))
            ->assertOk();

        Excel::assertDownloaded('rekap-surat-keluar.xlsx');
    }

    public function test_export_rekap_surat_keluar_pdf_bisa_difilter_bidang(): void
    {
        $bidang = Bidang::factory()->create();
        SuratKeluar::factory()->create(['bidang_pembuat_id' => $bidang->id, 'tanggal_surat' => '2026-09-10']);

        $response = $this->actingAs($this->arsiparis())
            ->get(route('rekap.surat-keluar', [
                'format' => 'pdf',
                'bulan' => 9,
                'tahun' => 2026,
                'bidang_id' => $bidang->id,
            ]));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
    }

    public function test_non_arsiparis_tidak_bisa_export_rekap_surat_keluar(): void
    {
        $this->actingAs($this->sekretaris())
            ->get(route('rekap.surat-keluar'))
            ->assertForbidden();
    }
}
