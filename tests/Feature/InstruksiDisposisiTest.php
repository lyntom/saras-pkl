<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\SifatSurat;
use App\Models\Disposisi;
use App\Models\Instruksi;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Services\Wa\WaNotifier;
use Barryvdh\DomPDF\Facade\Pdf;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ViewErrorBag;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InstruksiDisposisiTest extends TestCase
{
    use RefreshDatabase;

    public static function modeProvider(): array
    {
        return ['awal' => [true], 'teruskan' => [false]];
    }

    private function form(bool $awal): array
    {
        Queue::fake();
        $pengirim = User::factory()->create(['role' => $awal ? Role::KepalaDinas : Role::Sekretaris]);
        $penerima = User::factory()->create(['role' => $awal ? Role::Sekretaris : Role::KepalaBidang]);
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $pengirim->id]);
        $this->actingAs($pengirim);
        if ($awal) {
            return [route('disposisi.store', $surat), ['kepada_user_id' => $penerima->id, 'sifat_surat' => 'biasa']];
        }
        $node = Disposisi::factory()->create(['surat_masuk_id' => $surat->id, 'kepada_user_id' => $pengirim->id]);

        return [route('disposisi.teruskan.store', $node), ['kepada_user_id' => $penerima->id]];
    }

    #[DataProvider('modeProvider')]
    public function test_instruksi_wajib_meski_ada_catatan_atau_wajib_dihadiri(bool $awal): void
    {
        [$url, $data] = $this->form($awal);
        $count = Disposisi::count();
        $this->post($url, $data + ['catatan_arahan' => 'Ada catatan', 'wajib_dihadiri' => '1'])
            ->assertSessionHasErrors('instruksi');
        $this->assertDatabaseCount('disposisis', $count);
    }

    #[DataProvider('modeProvider')]
    public function test_lainnya_wajib_diisi_bila_dicentang(bool $awal): void
    {
        [$url, $data] = $this->form($awal);
        $this->post($url, $data + ['lainnya' => '1', 'instruksi_lainnya' => '   '])
            ->assertSessionHasErrors('instruksi_lainnya');
    }

    #[DataProvider('modeProvider')]
    public function test_lainnya_maksimal_255_karakter(bool $awal): void
    {
        [$url, $data] = $this->form($awal);
        $this->post($url, $data + ['lainnya' => '1', 'instruksi_lainnya' => str_repeat('a', 256)])
            ->assertSessionHasErrors('instruksi_lainnya');
    }

    #[DataProvider('modeProvider')]
    public function test_lainnya_saja_valid_dan_wajib_dihadiri_hanya_tersimpan_dari_kadis(bool $awal): void
    {
        [$url, $data] = $this->form($awal);
        $teks = str_repeat('a', 255);
        $this->post($url, $data + ['instruksi' => [], 'lainnya' => '1', 'instruksi_lainnya' => $teks, 'wajib_dihadiri' => '1'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $node = Disposisi::latest('id')->first();
        $this->assertSame($teks, $node->instruksi_lainnya);
        $this->assertSame($awal, $node->wajib_dihadiri);
        $this->assertCount(0, $node->instruksis);
    }

    #[DataProvider('modeProvider')]
    public function test_teks_lainnya_dibuang_bila_checkbox_tidak_dicentang(bool $awal): void
    {
        [$url, $data] = $this->form($awal);
        $this->post($url, $data + ['instruksi' => [Instruksi::factory()->create()->id], 'instruksi_lainnya' => 'Harus dibuang'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $node = Disposisi::latest('id')->first();
        $this->assertNull($node->instruksi_lainnya);
        $this->assertFalse($node->wajib_dihadiri);
    }

    public function test_tujuan_yang_sudah_diteruskan_menghasilkan_tepat_satu_pesan(): void
    {
        $sekretaris = User::factory()->create(['role' => Role::Sekretaris]);
        $node = Disposisi::factory()->create(['kepada_user_id' => $sekretaris->id]);
        $penerima = User::factory()->create(['role' => Role::KepalaBidang]);
        Disposisi::factory()->create(['parent_id' => $node->id, 'surat_masuk_id' => $node->surat_masuk_id, 'kepada_user_id' => $penerima->id]);
        $urlForm = route('disposisi.teruskan.create', $node);
        $this->actingAs($sekretaris)->from($urlForm)->post(route('disposisi.teruskan.store', $node), [
            'kepada_user_id' => $penerima->id,
            'instruksi' => [Instruksi::factory()->create()->id],
        ])->assertRedirect($urlForm)->assertSessionHasErrors('kepada_user_id');

        $this->assertCount(1, session('errors')->all());
        $pesan = 'Anda sudah pernah meneruskan disposisi ini ke pegawai tersebut.';
        $this->assertSame($pesan, session('errors')->first());
        $page = $this->withCookie(config('session.cookie'), session()->getId())->get($urlForm)->assertOk();
        $this->assertSame(1, substr_count($page->getContent(), $pesan));
        $this->assertDatabaseCount('disposisis', 2);
    }

    public function test_label_instruksi_sama_di_pohon_cetak_dan_wa(): void
    {
        $node = Disposisi::factory()->create(['wajib_dihadiri' => true, 'instruksi_lainnya' => 'Siapkan bahan rapat']);
        $node->instruksis()->attach(Instruksi::factory()->create(['nama_instruksi' => 'Koordinasikan']));
        $this->actingAs($node->kepadaUser);
        $pohon = $this->get(route('surat-masuk.disposisi', $node->surat_masuk_id))->assertOk();
        $cetak = view('cetak.disposisi', ['disposisi' => $node])->render();
        $pesan = app(WaNotifier::class)->disposisiBaru($node)->isi_pesan;
        foreach (['Koordinasikan', 'Wajib dihadiri', 'Lainnya: Siapkan bahan rapat'] as $label) {
            $pohon->assertSee($label);
            $this->assertStringContainsString($label, $cetak);
            $this->assertStringContainsString($label, $pesan);
        }
        $pohon->assertSee('whitespace-normal break-words max-w-full', false);
        $this->get(route('disposisi.cetak', $node))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_wa_rahasia_tidak_membocorkan_instruksi_lainnya(): void
    {
        $surat = SuratMasuk::factory()->create(['sifat_surat' => SifatSurat::Rahasia, 'perihal' => 'Perihal rahasia']);
        $node = Disposisi::factory()->create(['surat_masuk_id' => $surat->id, 'instruksi_lainnya' => 'Instruksi rahasia', 'catatan_arahan' => 'Catatan rahasia', 'wajib_dihadiri' => true]);
        $pesan = app(WaNotifier::class)->disposisiBaru($node)->isi_pesan;
        $this->assertStringContainsString('RAHASIA', $pesan);
        foreach (['Perihal rahasia', 'Instruksi rahasia', 'Catatan rahasia'] as $rahasia) {
            $this->assertStringNotContainsString($rahasia, $pesan);
        }
    }

    public function test_chip_pdf_membungkus_teks_255_karakter_tanpa_spasi(): void
    {
        $node = Disposisi::factory()->create(['wajib_dihadiri' => true, 'instruksi_lainnya' => str_repeat('a', 255)]);
        $pdf = Pdf::loadView('cetak.disposisi', ['disposisi' => $node])->setPaper('a4');
        $chips = [];
        $teks = [];
        $pdf->getDomPDF()->setCallbacks([[
            'event' => 'end_frame',
            'f' => function ($frame) use (&$chips, &$teks) {
                $element = $frame->get_node();
                if ($element instanceof \DOMElement && $element->getAttribute('class') === 'instruksi-chip') {
                    $chips[] = $frame->get_padding_box();
                }
                if ($element instanceof \DOMText && trim($element->textContent) !== '') {
                    for ($parent = $frame->get_parent(); $parent; $parent = $parent->get_parent()) {
                        $node = $parent->get_node();
                        if ($node instanceof \DOMElement && $node->getAttribute('class') === 'instruksi-chip') {
                            $teks[] = $frame->get_padding_box();
                            break;
                        }
                    }
                }
            },
        ]]);
        $pdf->output();
        $this->assertCount(2, $chips);
        $this->assertNotEmpty($teks);
        foreach (array_merge($chips, $teks) as $box) {
            $this->assertLessThanOrEqual(560, $box['x'] + $box['w']);
        }
        $this->assertGreaterThan($chips[0]['h'], $chips[1]['h']);
        $this->assertSame(1, $pdf->getDomPDF()->getCanvas()->get_page_count());
    }

    public function test_instruksi_duplikat_ditolak_tanpa_menabrak_primary_key(): void
    {
        $kadis = User::factory()->create(['role' => Role::KepalaDinas]);
        $sekre = User::factory()->create(['role' => Role::Sekretaris]);
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);
        $instruksi = Instruksi::factory()->create();

        $this->actingAs($kadis)->post(route('disposisi.store', $surat), [
            'sifat_surat' => 'biasa',
            'kepada_user_id' => $sekre->id,
            'instruksi' => [$instruksi->id, $instruksi->id],
        ])->assertSessionHasErrors('instruksi.0');
        $this->assertDatabaseCount('disposisis', 0);
    }

    public function test_instruksi_nonaktif_tidak_bisa_dipilih_untuk_disposisi_baru(): void
    {
        $kadis = User::factory()->create(['role' => Role::KepalaDinas]);
        $sekre = User::factory()->create(['role' => Role::Sekretaris]);
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);
        $instruksi = Instruksi::factory()->create(['aktif' => false]);

        $this->actingAs($kadis)->post(route('disposisi.store', $surat), [
            'sifat_surat' => 'biasa',
            'kepada_user_id' => $sekre->id,
            'instruksi' => [$instruksi->id],
        ])->assertSessionHasErrors('instruksi.0');
        $this->assertDatabaseCount('disposisis', 0);
    }

    public function test_semua_form_disposisi_memakai_dropdown_penerima_tunggal_dan_sifat_yang_valid(): void
    {
        $kadis = User::factory()->create(['role' => Role::KepalaDinas]);
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);
        $node = Disposisi::factory()->create(['surat_masuk_id' => $surat->id]);
        $tujuan = User::factory()->count(2)->create(['role' => Role::Sekretaris]);
        $views = ['disposisi.create', 'kadis.disposisi-buat', 'plt-kadis.disposisi-buat', 'plh-kadis.disposisi-buat', 'disposisi.teruskan'];
        foreach (['sekre', 'plt-sekre', 'plh-sekre', 'kabid', 'plt-kabid', 'plh-kabid', 'kasubbag', 'plt-kasubbag', 'plh-kasubbag'] as $prefix) {
            $views[] = $prefix.'.disposisi-teruskan';
        }
        $this->actingAs($kadis);
        view()->share('errors', new ViewErrorBag);

        foreach ($views as $view) {
            $html = view($view, [
                'suratMasuk' => $surat,
                'disposisi' => $node,
                'tujuanOptions' => $tujuan,
                'instruksis' => collect(),
            ])->render();
            $dom = new DOMDocument;
            @$dom->loadHTML($html);
            $xpath = new DOMXPath($dom);
            $this->assertCount(1, $xpath->query('//select[@name="kepada_user_id"][not(@multiple)]'), $view);
            foreach ($xpath->query('//select[@name="sifat_surat"]/option[@value!=""]') as $option) {
                $this->assertNotNull(SifatSurat::tryFrom($option->getAttribute('value')), $view);
            }
        }
    }
}
