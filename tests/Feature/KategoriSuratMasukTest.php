<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\SuratMasuk;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class KategoriSuratMasukTest extends TestCase
{
    use RefreshDatabase;

    public static function pencatatProvider(): array
    {
        return LayoutFlashTest::pencatatProvider();
    }

    #[DataProvider('pencatatProvider')]
    public function test_form_tambah_kategori_umum_tanpa_dropdown(Role $role, string $prefix): void
    {
        $this->actingAs(User::factory()->create(['role' => $role]));
        foreach ([route('surat-masuk.create'), url("/{$prefix}/surat-masuk/tambah")] as $url) {
            $response = $this->get($url)->assertOk();
            $dom = new DOMDocument;
            @$dom->loadHTML($response->getContent());
            $xpath = new DOMXPath($dom);
            $this->assertCount(0, $xpath->query('//select[@name="kategori"]'));
            $this->assertCount(1, $xpath->query('//input[@type="hidden"][@name="kategori"][@value="umum"]'));
            $response->assertSee('Umum');
        }
    }

    #[DataProvider('pencatatProvider')]
    public function test_server_memaksa_umum_meski_kategori_request_diubah(Role $role, string $prefix): void
    {
        $this->actingAs(User::factory()->create(['role' => $role]));
        foreach ([route('surat-masuk.store'), url("/{$prefix}/surat-masuk/store")] as $url) {
            foreach (['umum', 'undangan', 'rahasia', null, ['undangan']] as $index => $kategori) {
                $this->post($url, [
                    'nomor_surat_asal' => "SM-{$index}", 'tanggal_surat' => '2026-11-23', 'tanggal_diterima' => '2026-11-24',
                    'asal_instansi' => 'Instansi Uji', 'perihal' => 'Surat contoh', 'kategori' => $kategori,
                ])->assertRedirect();
                $this->assertSame('umum', SuratMasuk::latest('id')->firstOrFail()->kategori->value);
            }
        }
        $this->assertDatabaseCount('undangans', 0);
    }

    public function test_edit_surat_lama_tetap_mempertahankan_kategori_undangan(): void
    {
        $surat = SuratMasuk::factory()->create(['kategori' => 'undangan']);
        $this->actingAs(User::factory()->create(['role' => Role::Admin]))->put(route('surat-masuk.update', $surat), [
            'nomor_surat_asal' => $surat->nomor_surat_asal, 'tanggal_surat' => $surat->tanggal_surat->format('Y-m-d'),
            'tanggal_diterima' => $surat->tanggal_diterima->format('Y-m-d'), 'asal_instansi' => $surat->asal_instansi,
            'perihal' => 'Perihal diperbarui', 'kategori' => 'undangan',
        ])->assertRedirect();
        $this->assertSame('undangan', $surat->fresh()->kategori->value);
    }
}
