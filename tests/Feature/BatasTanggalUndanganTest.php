<?php

namespace Tests\Feature;

use App\Enums\JenisPelaksanaan;
use App\Enums\KategoriSurat;
use App\Enums\Role;
use App\Models\SuratMasuk;
use App\Models\Undangan;
use App\Models\User;
use Carbon\CarbonImmutable;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BatasTanggalUndanganTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Di WITA sudah tanggal 25, sementara UTC masih tanggal 24.
        $this->travelTo(CarbonImmutable::parse('2026-11-25 00:30:00', 'Asia/Makassar'));
        $this->actingAs(User::factory()->create(['role' => Role::Arsiparis]));
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    public static function tanggalProvider(): array
    {
        return self::untukSemuaAlur([
            'hari ini WITA' => ['2026-11-25', true],
            'besok' => ['2026-11-26', true],
            'tepat enam bulan' => ['2027-05-25', true],
            'kemarin' => ['2026-11-24', false],
            'lebih dari enam bulan' => ['2027-05-26', false],
            'tahun ekstrem' => ['2099-01-01', false],
            'tanggal tidak ada' => ['2026-11-31', false],
            'tanggal dengan jam' => ['2026-11-25 09:00:00', false],
            'tanggal kosong' => ['', false],
        ]);
    }

    #[DataProvider('tanggalProvider')]
    public function test_batas_tanggal_di_server_untuk_tambah_dan_edit(string $alur, string $tanggal, bool $valid): void
    {
        $undangan = $alur === 'edit' ? $this->undanganAwal() : null;
        $response = $this->kirimAgenda($alur, $this->payload($tanggal, '09:00'), $undangan);

        if (! $valid) {
            $response->assertSessionHasErrors('tanggal_pelaksanaan');
            $this->assertDatabaseCount('undangans', $undangan ? 1 : 0);
            $this->assertDatabaseCount('undangan_pesertas', 0);
            if ($undangan) {
                $this->assertSame('Agenda awal', $undangan->fresh()->nama_acara);
                $this->assertSame('2026-11-26', $undangan->fresh()->tanggal_pelaksanaan->toDateString());
            }

            return;
        }

        $response->assertSessionHasNoErrors()->assertRedirect();
        $tersimpan = $undangan ? $undangan->fresh() : Undangan::firstOrFail();
        $this->assertSame($tanggal, $tersimpan->tanggal_pelaksanaan->toDateString());
        $this->assertDatabaseCount('undangan_pesertas', $alur === 'edit' ? 0 : 1);
    }

    public static function jamProvider(): array
    {
        return self::untukSemuaAlur([
            'tengah malam' => ['00:00', true],
            'akhir hari' => ['23:59', true],
            'sudah lewat beberapa jam' => ['09:00', true],
            'telat input satu menit' => ['15:29', true],
            'jam saat ini' => ['15:30', true],
            'jam 24' => ['24:00', false],
            'menit 60' => ['12:60', false],
            'tanpa nol awal' => ['9:00', false],
            'dengan detik' => ['09:00:00', false],
            'format AM PM' => ['09:00 PM', false],
            'jam kosong' => ['', false],
        ]);
    }

    #[DataProvider('jamProvider')]
    public function test_jam_bebas_dalam_format_24_jam_meski_sudah_lewat_hari_ini(string $alur, string $jam, bool $valid): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-25 15:30:00', 'Asia/Makassar'));
        $undangan = $alur === 'edit' ? $this->undanganAwal() : null;
        $response = $this->kirimAgenda($alur, $this->payload('2026-11-25', $jam), $undangan);

        if (! $valid) {
            $response->assertSessionHasErrors('waktu_mulai');
            $this->assertDatabaseCount('undangans', $undangan ? 1 : 0);
            $this->assertDatabaseCount('undangan_pesertas', 0);
            if ($undangan) {
                $this->assertSame('10:00', substr((string) $undangan->fresh()->waktu_mulai, 0, 5));
            }

            return;
        }

        $response->assertSessionHasNoErrors()->assertRedirect();
        $tersimpan = $undangan ? $undangan->fresh() : Undangan::firstOrFail();
        $this->assertSame('2026-11-25', $tersimpan->tanggal_pelaksanaan->toDateString());
        $this->assertSame($jam, substr((string) $tersimpan->waktu_mulai, 0, 5));
    }

    public function test_rute_lama_admin_dan_arsiparis_memakai_batas_tanggal_dan_menerima_jam_lewat(): void
    {
        foreach ([Role::Admin, Role::Arsiparis] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $prefix = $role === Role::Admin ? 'admin' : 'arsiparis';
            $surat = SuratMasuk::factory()->create(['kategori' => KategoriSurat::Undangan]);
            $storeUrl = $prefix === 'admin' ? '/admin/undangan/store' : '/arsiparis/undangan';
            $payload = $this->payload('2026-11-24', '00:00') + ['surat_masuk_id' => $surat->id];

            $this->post($storeUrl, $payload)->assertSessionHasErrors('tanggal_pelaksanaan');
            $payload['tanggal_pelaksanaan'] = '2027-05-26';
            $this->post($storeUrl, $payload)->assertSessionHasErrors('tanggal_pelaksanaan');

            // Alias lama tanggal_waktu juga menerima jam lewat pada hari ini.
            unset($payload['tanggal_pelaksanaan'], $payload['waktu_mulai']);
            $payload['tanggal_waktu'] = '2026-11-25T00:00';
            $this->post($storeUrl, $payload)->assertSessionHasNoErrors()->assertRedirect();
            $undangan = $surat->undangan()->firstOrFail();
            $this->assertSame('2026-11-25', $undangan->tanggal_pelaksanaan->toDateString());
            $this->assertSame('00:00', substr((string) $undangan->waktu_mulai, 0, 5));

            $updateUrl = '/'.$prefix.'/undangan/update/'.$undangan->id;
            $this->put($updateUrl, $this->payload('2026-11-24', '23:59'))
                ->assertSessionHasErrors('tanggal_pelaksanaan');
            $this->put($updateUrl, $this->payload('2027-05-26', '23:59'))
                ->assertSessionHasErrors('tanggal_pelaksanaan');
        }
    }

    public function test_form_admin_arsiparis_dan_kanonis_memiliki_batas_tanggal_dan_jam(): void
    {
        $surat = SuratMasuk::factory()->create(['kategori' => KategoriSurat::Undangan]);
        $undangan = $this->undanganAwal();

        foreach ([Role::Admin, Role::Arsiparis] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $prefix = $role === Role::Admin ? 'admin' : 'arsiparis';
            foreach ([
                route('undangan.create-mandiri'),
                route('undangan.lengkapi', $surat),
                '/'.$prefix.'/undangan/tambah/'.$surat->id,
                route('undangan.edit', $undangan),
                '/'.$prefix.'/undangan/edit/'.$undangan->id,
            ] as $url) {
                $page = $this->get($url)->assertOk();
                $this->assertBatasForm($page->getContent(), '2026-11-25', '2027-05-25');
            }

            $page = $this->get(route('undangan.lengkapi', $surat))->assertOk();
            $this->assertBatasForm(view('undangan.create', $page->original->getData())->render(), '2026-11-25', '2027-05-25');
            $data = ['jenisOptions' => JenisPelaksanaan::cases(), 'kadisOptions' => collect()];
            $this->assertBatasForm(view($prefix.'.undangan-create-mandiri', $data)->render(), '2026-11-25', '2027-05-25');
        }
    }

    public static function toleransiProvider(): array
    {
        return [
            'toleransi tiga bulan' => ['2026-11-25', 3, '2027-02-25'],
            'akhir bulan Februari' => ['2026-08-31', 6, '2027-02-28'],
            'Februari tahun kabisat' => ['2027-08-31', 6, '2028-02-29'],
        ];
    }

    #[DataProvider('toleransiProvider')]
    public function test_toleransi_konfigurasi_dan_akhir_bulan_sama_di_form_dan_server(string $hariIni, int $bulan, string $maksimal): void
    {
        $this->travelTo(CarbonImmutable::parse($hariIni.' 00:30:00', 'Asia/Makassar'));
        config(['saras.tanggal_undangan.toleransi_bulan' => $bulan]);
        $page = $this->get(route('undangan.create-mandiri'))->assertOk();
        $this->assertBatasForm($page->getContent(), $hariIni, $maksimal);

        $this->post(route('undangan.store-mandiri'), $this->payload($maksimal, '00:00'))
            ->assertSessionHasNoErrors()->assertRedirect();
        $lewat = CarbonImmutable::parse($maksimal)->addDay()->toDateString();
        $this->post(route('undangan.store-mandiri'), $this->payload($lewat, '00:00'))
            ->assertSessionHasErrors('tanggal_pelaksanaan');
        $this->assertDatabaseCount('undangans', 1);
    }

    private static function untukSemuaAlur(array $cases): array
    {
        $data = [];
        foreach (['mandiri', 'surat', 'edit'] as $alur) {
            foreach ($cases as $name => $case) {
                $data[$alur.' '.$name] = [$alur, ...$case];
            }
        }

        return $data;
    }

    private function undanganAwal(): Undangan
    {
        return Undangan::factory()->create([
            'nama_acara' => 'Agenda awal', 'tanggal_pelaksanaan' => '2026-11-26', 'waktu_mulai' => '10:00',
        ]);
    }

    private function payload(string $tanggal, string $jam): array
    {
        return [
            'nama_acara' => 'Rapat mendadak', 'tanggal_pelaksanaan' => $tanggal, 'waktu_mulai' => $jam,
            'tempat_acara' => 'Aula', 'jenis_pelaksanaan' => 'offline',
            'diteruskan_ke' => User::factory()->create(['role' => Role::KepalaDinas])->id,
        ];
    }

    private function kirimAgenda(string $alur, array $payload, ?Undangan $undangan): TestResponse
    {
        if ($alur === 'edit') {
            unset($payload['diteruskan_ke']);
        }

        return match ($alur) {
            'mandiri' => $this->post(route('undangan.store-mandiri'), $payload),
            'surat' => $this->post(route('undangan.lengkapi.store', SuratMasuk::factory()->create(['kategori' => KategoriSurat::Undangan])), $payload),
            'edit' => $this->put(route('undangan.update', $undangan), $payload),
        };
    }

    private function assertBatasForm(string $html, string $minimal, string $maksimal): void
    {
        $tanggal = $this->input($html, 'tanggal_pelaksanaan');
        $this->assertSame('date', $tanggal->getAttribute('type'));
        $this->assertSame($minimal, $tanggal->getAttribute('min'));
        $this->assertSame($maksimal, $tanggal->getAttribute('max'));
        $jam = $this->input($html, 'waktu_mulai');
        $this->assertSame('time', $jam->getAttribute('type'));
        $this->assertSame('00:00', $jam->getAttribute('min'));
        $this->assertSame('23:59', $jam->getAttribute('max'));
        $this->assertSame('60', $jam->getAttribute('step'));
    }

    private function input(string $html, string $name): DOMElement
    {
        $dom = new DOMDocument;
        @$dom->loadHTML($html);
        $inputs = (new DOMXPath($dom))->query('//input[@name="'.$name.'"]');
        $this->assertSame(1, $inputs->length);

        return $inputs->item(0);
    }
}
