<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Bidang;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\User;
use Carbon\CarbonImmutable;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BatasTanggalSuratTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Di WITA sudah tanggal 25, sementara UTC masih tanggal 24.
        $this->travelTo(CarbonImmutable::parse('2026-11-25 00:30:00', 'Asia/Makassar'));
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    public static function tanggalMasukProvider(): array
    {
        $cases = [
            'hari ini' => ['2026-11-25', '2026-11-25', 0, []],
            'tepat dua tahun' => ['2024-11-25', '2026-11-25', 0, []],
            'lebih dari dua tahun' => ['2024-11-24', '2026-11-25', 0, ['tanggal_surat']],
            'tahun ekstrem' => ['1999-01-01', '2026-11-25', 0, ['tanggal_surat']],
            'dokumen lama' => ['1999-01-01', '1999-01-02', 1, []],
            'dokumen lama diterima sekarang' => ['1999-01-01', '2026-11-25', 1, []],
            'surat masa depan' => ['2026-11-26', '2026-11-25', 0, ['tanggal_surat']],
            'dokumen lama masa depan' => ['2026-11-26', '2026-11-25', 1, ['tanggal_surat']],
            'diterima masa depan' => ['2026-11-25', '2026-11-26', 0, ['tanggal_diterima']],
            'dokumen lama diterima masa depan' => ['1999-01-01', '2026-11-26', 1, ['tanggal_diterima']],
            'diterima sebelum dibuat' => ['2026-11-25', '2026-11-24', 0, ['tanggal_diterima']],
            'dokumen lama diterima sebelum dibuat' => ['1999-01-02', '1999-01-01', 1, ['tanggal_diterima']],
            'tanggal tidak ada' => ['2026-02-30', '2026-11-25', 0, ['tanggal_surat']],
            'tanggal terima tidak ada' => ['2026-11-25', '2026-11-31', 0, ['tanggal_diterima']],
            'tanggal dengan jam' => ['2026-11-25 01:00:00', '2026-11-25', 0, ['tanggal_surat']],
            'opsi tidak valid' => ['2026-11-25', '2026-11-25', 'ya', ['dokumen_lama']],
        ];

        $data = [];
        foreach ([false, true] as $edit) {
            foreach ($cases as $name => $case) {
                $data[($edit ? 'edit ' : 'tambah ').$name] = [$edit, ...$case];
            }
        }

        return $data;
    }

    #[DataProvider('tanggalMasukProvider')]
    public function test_batas_tanggal_surat_masuk_di_server(bool $edit, string $tanggal, string $diterima, int|string $dokumenLama, array $errors): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Arsiparis]));
        $surat = $edit ? SuratMasuk::factory()->create([
            'tanggal_surat' => '2026-11-25', 'tanggal_diterima' => '2026-11-25',
        ]) : null;
        $payload = $this->payloadMasuk($tanggal, $diterima) + ['dokumen_lama' => $dokumenLama];
        $response = $edit
            ? $this->put(route('surat-masuk.update', $surat), $payload)
            : $this->post(route('surat-masuk.store'), $payload);

        if ($errors) {
            $response->assertSessionHasErrors($errors);
            if ($edit) {
                $this->assertSame('2026-11-25', $surat->fresh()->tanggal_surat->toDateString());
                $this->assertSame('2026-11-25', $surat->fresh()->tanggal_diterima->toDateString());
            } else {
                $this->assertDatabaseCount('surat_masuks', 0);
            }

            return;
        }

        $response->assertSessionHasNoErrors()->assertRedirect($edit ? route('surat-masuk.show', $surat) : route('surat-masuk.index'));
        $tersimpan = $edit ? $surat->fresh() : SuratMasuk::firstOrFail();
        $this->assertSame($tanggal, $tersimpan->tanggal_surat->toDateString());
        $this->assertSame($diterima, $tersimpan->tanggal_diterima->toDateString());
    }

    public static function tanggalKeluarProvider(): array
    {
        $data = [];
        foreach ([false, true] as $edit) {
            foreach ([
                'hari ini' => ['2026-11-25', true],
                'tepat tiga bulan' => ['2026-08-25', true],
                'lebih dari tiga bulan' => ['2026-08-24', false],
                'masa depan' => ['2026-11-26', false],
                'tahun ekstrem' => ['1999-01-01', false],
                'tanggal tidak ada' => ['2026-02-30', false],
                'tanggal dengan jam' => ['2026-11-25 01:00:00', false],
            ] as $name => $case) {
                $data[($edit ? 'edit ' : 'tambah ').$name] = [$edit, ...$case];
            }
        }

        return $data;
    }

    #[DataProvider('tanggalKeluarProvider')]
    public function test_batas_tanggal_surat_keluar_di_server(bool $edit, string $tanggal, bool $valid): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Arsiparis]));
        $surat = $edit ? SuratKeluar::factory()->create(['tanggal_surat' => '2026-11-25']) : null;
        $payload = $this->payloadKeluar($tanggal);
        $response = $edit
            ? $this->put(route('surat-keluar.update', $surat), $payload)
            : $this->post(route('surat-keluar.store'), $payload);

        if (! $valid) {
            $response->assertSessionHasErrors('tanggal_surat');
            if ($edit) {
                $this->assertSame('2026-11-25', $surat->fresh()->tanggal_surat->toDateString());
            } else {
                $this->assertDatabaseCount('surat_keluars', 0);
            }

            return;
        }

        $response->assertSessionHasNoErrors()->assertRedirect(route('surat-keluar.index'));
        $tersimpan = $edit ? $surat->fresh() : SuratKeluar::firstOrFail();
        $this->assertSame($tanggal, $tersimpan->tanggal_surat->toDateString());
    }

    public function test_tanggal_asli_arsip_keluar_bisa_dipertahankan_tetapi_tanggal_lama_lain_ditolak(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        $surat = SuratKeluar::factory()->create(['tanggal_surat' => '1999-01-01']);
        $payload = $this->payloadKeluar('1999-01-01');

        $this->put(route('surat-keluar.update', $surat), $payload)
            ->assertSessionHasNoErrors()->assertRedirect(route('surat-keluar.index'));
        $this->assertSame('1999-01-01', $surat->fresh()->tanggal_surat->toDateString());

        $payload['tanggal_surat'] = '1999-01-02';
        $this->put(route('surat-keluar.update', $surat), $payload)->assertSessionHasErrors('tanggal_surat');
        $this->assertSame('1999-01-01', $surat->fresh()->tanggal_surat->toDateString());
    }

    public function test_tanggal_asli_arsip_keluar_di_masa_depan_tetap_ditolak(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        $surat = SuratKeluar::factory()->create(['tanggal_surat' => '2026-11-26']);

        $this->put(route('surat-keluar.update', $surat), $this->payloadKeluar('2026-11-26'))
            ->assertSessionHasErrors('tanggal_surat');
    }

    public function test_rute_lama_admin_dan_arsiparis_juga_menolak_tanggal_masa_depan(): void
    {
        foreach ([Role::Admin, Role::Arsiparis] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $prefix = $role === Role::Admin ? 'admin' : 'arsiparis';
            $masuk = SuratMasuk::factory()->create(['tanggal_surat' => '2026-11-25', 'tanggal_diterima' => '2026-11-25']);
            $keluar = SuratKeluar::factory()->create(['tanggal_surat' => '2026-11-25']);

            $this->post('/'.$prefix.'/surat-masuk/store', $this->payloadMasuk('2026-11-25', '2026-11-26'))
                ->assertSessionHasErrors('tanggal_diterima');
            $this->post($prefix === 'admin' ? '/admin/surat-keluar/store' : '/arsiparis/surat-keluar', $this->payloadKeluar('2026-11-26'))
                ->assertSessionHasErrors('tanggal_surat');
            if ($prefix === 'admin') {
                $this->put('/admin/surat-masuk/update/'.$masuk->id, $this->payloadMasuk('2026-11-25', '2026-11-26'))
                    ->assertSessionHasErrors('tanggal_diterima');
            }
            $this->put('/'.$prefix.'/surat-keluar/update/'.$keluar->id, $this->payloadKeluar('2026-11-26'))
                ->assertSessionHasErrors('tanggal_surat');
        }
    }

    public function test_form_tambah_dan_edit_admin_arsiparis_dan_kanonis_memiliki_batas_tanggal(): void
    {
        $masuk = SuratMasuk::factory()->create(['tanggal_surat' => '2026-11-24', 'tanggal_diterima' => '2026-11-25']);
        $keluar = SuratKeluar::factory()->create(['tanggal_surat' => '2026-11-24']);
        foreach ([Role::Admin, Role::Arsiparis] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $prefix = $role === Role::Admin ? 'admin' : 'arsiparis';
            foreach ([route('surat-masuk.create'), '/'.$prefix.'/surat-masuk/tambah', route('surat-masuk.edit', $masuk), '/'.$prefix.'/surat-masuk/edit/'.$masuk->id] as $url) {
                $page = $this->get($url)->assertOk();
                $this->assertBatasMasuk($page->getContent());
                $view = str_contains($url, 'edit') ? 'surat-masuk.edit' : 'surat-masuk.create';
                $this->assertBatasMasuk(view($view, $page->original->getData())->render());
            }
            foreach ([route('surat-keluar.create'), '/'.$prefix.'/surat-keluar/tambah', route('surat-keluar.edit', $keluar), '/'.$prefix.'/surat-keluar/edit/'.$keluar->id] as $url) {
                $page = $this->get($url)->assertOk();
                $input = $this->inputTanggal($page->getContent(), 'tanggal_surat');
                $this->assertSame('2026-08-25', $input->getAttribute('min'));
                $this->assertSame('2026-11-25', $input->getAttribute('max'));
            }
        }
    }

    public function test_form_edit_arsip_lama_mempertahankan_tanggal_asli(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Arsiparis]));
        $masuk = SuratMasuk::factory()->create(['tanggal_surat' => '1999-01-01', 'tanggal_diterima' => '1999-01-02']);
        $keluar = SuratKeluar::factory()->create(['tanggal_surat' => '1999-01-01']);
        $page = $this->get(route('surat-masuk.edit', $masuk))->assertOk();
        $input = $this->inputTanggal($page->getContent(), 'tanggal_surat');
        $this->assertSame('', $input->getAttribute('min'));
        $this->assertSame('2026-11-25', $input->getAttribute('max'));
        $dom = new DOMDocument;
        @$dom->loadHTML($page->getContent());
        $checkbox = (new DOMXPath($dom))->query('//input[@type="checkbox" and @name="dokumen_lama"]')->item(0);
        $this->assertTrue($checkbox->hasAttribute('checked'));

        $page = $this->get(route('surat-keluar.edit', $keluar))->assertOk();
        $input = $this->inputTanggal($page->getContent(), 'tanggal_surat');
        $this->assertSame('1999-01-01', $input->getAttribute('min'));
        $this->assertSame('2026-08-25', $input->getAttribute('data-tanggal-minimal'));
        $this->assertSame('1999-01-01', $input->getAttribute('data-tanggal-asli'));
        $this->assertSame('2026-11-25', $input->getAttribute('max'));
    }

    private function assertBatasMasuk(string $html): void
    {
        $surat = $this->inputTanggal($html, 'tanggal_surat');
        $diterima = $this->inputTanggal($html, 'tanggal_diterima');
        $this->assertSame('2024-11-25', $surat->getAttribute('min'));
        $this->assertSame('2026-11-25', $surat->getAttribute('max'));
        $this->assertSame($surat->getAttribute('value'), $diterima->getAttribute('min'));
        $this->assertSame('2026-11-25', $diterima->getAttribute('max'));
    }

    private function inputTanggal(string $html, string $name): DOMElement
    {
        $dom = new DOMDocument;
        @$dom->loadHTML($html);
        $inputs = (new DOMXPath($dom))->query('//input[@type="date" and @name="'.$name.'"]');
        $this->assertSame(1, $inputs->length);

        return $inputs->item(0);
    }

    private function payloadMasuk(string $tanggal, string $diterima): array
    {
        return [
            'nomor_surat_asal' => 'SM/TANGGAL/2026', 'tanggal_surat' => $tanggal, 'tanggal_diterima' => $diterima,
            'asal_instansi' => 'Instansi Uji', 'perihal' => 'Pengujian batas tanggal', 'kategori' => 'umum',
        ];
    }

    private function payloadKeluar(string $tanggal): array
    {
        return [
            'nomor_surat' => 'SK/TANGGAL/2026', 'tanggal_surat' => $tanggal,
            'instansi_tujuan' => 'Instansi Uji', 'perihal' => 'Pengujian batas tanggal',
            'bidang_pembuat_id' => Bidang::factory()->create()->id,
        ];
    }
}
