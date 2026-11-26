<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusKehadiran;
use App\Jobs\KirimNotifikasiWa;
use App\Models\Disposisi;
use App\Models\Undangan;
use App\Models\UndanganPeserta;
use App\Models\User;
use App\Services\Wa\WaNotifier;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UndanganWaktuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-24 08:59:59', 'Asia/Makassar'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function acara(bool $surat = false): Undangan
    {
        return ($surat ? Undangan::factory()->denganSurat() : Undangan::factory())->create([
            'tanggal_pelaksanaan' => '2026-11-24', 'waktu_mulai' => '09:00',
        ]);
    }

    public static function waktuProvider(): array
    {
        $cases = [];
        foreach ([['08:59:59', false], ['09:00:00', false], ['09:00:01', true]] as [$waktu, $lewat]) {
            foreach (['menghadiri', 'tidak_menghadiri'] as $konfirmasi) {
                $cases[$waktu.'-'.$konfirmasi] = [$waktu, $lewat, $konfirmasi];
            }
        }

        return $cases;
    }

    #[DataProvider('waktuProvider')]
    public function test_batas_waktu_konfirmasi_tepat_di_waktu_mulai(string $waktu, bool $lewat, string $konfirmasi): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-24 '.$waktu, 'Asia/Makassar'));
        $undangan = $this->acara();
        $peserta = UndanganPeserta::factory()->create(['undangan_id' => $undangan->id]);
        $this->assertSame($lewat, $undangan->sudahLewat());
        $this->assertSame($lewat ? StatusKehadiran::Alpa : StatusKehadiran::MenungguKonfirmasi, $peserta->statusTampilan());
        $response = $this->actingAs($peserta->user)->patch(route('kehadiran.konfirmasi', $peserta), [
            'status_kehadiran' => $konfirmasi, 'alasan_tidak_hadir' => 'Ada tugas dinas',
        ]);
        if ($lewat) {
            $response->assertForbidden();
            $this->assertSame(StatusKehadiran::MenungguKonfirmasi, $peserta->fresh()->status_kehadiran);
            $this->assertNull($peserta->fresh()->alasan_tidak_hadir);
        } else {
            $response->assertSessionHasNoErrors()->assertRedirect(route('kehadiran.index'));
            $this->assertSame(StatusKehadiran::from($konfirmasi), $peserta->fresh()->status_kehadiran);
        }
    }

    public function test_tanggal_dan_waktu_dibandingkan_dalam_wita_meski_now_utc(): void
    {
        $undangan = $this->acara();
        Carbon::setTestNow(Carbon::parse('2026-11-24 00:59:59', 'UTC'));
        $this->assertFalse($undangan->sudahLewat());
        Carbon::setTestNow(Carbon::parse('2026-11-24 01:00:01', 'UTC'));
        $this->assertTrue($undangan->sudahLewat());
        Carbon::setTestNow(Carbon::parse('2026-11-25 00:01:00', 'Asia/Makassar'));
        $this->assertTrue($undangan->sudahLewat());
    }

    public static function pesertaProvider(): array
    {
        $cases = [];
        foreach ([Role::KepalaDinas, Role::Sekretaris, Role::KepalaBidang, Role::KepalaSubBagian, Role::Jafung, Role::Staf] as $role) {
            foreach ($role->mendukungStatusJabatan() ? ['definitif', 'plt', 'plh'] : ['definitif'] as $status) {
                $cases[$role->value.'-'.$status] = [$role, $status];
            }
        }

        return $cases;
    }

    #[DataProvider('pesertaProvider')]
    public function test_semua_view_peserta_mengunci_tombol_dan_menampilkan_alpa(Role $role, string $status): void
    {
        Queue::fake();
        $user = User::factory()->create(['role' => $role, 'status_jabatan' => $status]);
        $peserta = UndanganPeserta::factory()->create(['undangan_id' => $this->acara()->id, 'user_id' => $user->id]);
        $this->actingAs($user)->get(route('kehadiran.index'))->assertOk()->assertSee(route('kehadiran.konfirmasi', $peserta), false);
        Carbon::setTestNow(Carbon::parse('2026-11-24 09:00:01', 'Asia/Makassar'));
        $page = $this->get(route('kehadiran.index'))->assertOk();
        $dom = new DOMDocument;
        @$dom->loadHTML($page->getContent());
        $xpath = new DOMXPath($dom);
        $this->assertCount(1, $xpath->query('//span[normalize-space(.)="Alpa"][contains(@class,"bg-red-50")]'));
        $this->assertCount(2, $xpath->query('//div[@data-kehadiran-terkunci]//button[@disabled]'));
        $this->assertCount(0, $xpath->query('//textarea[@name="alasan_tidak_hadir"]'));
        $page->assertSee('Konfirmasi kehadiran ditutup')->assertDontSee(route('kehadiran.konfirmasi', $peserta), false);
        $this->assertSame(StatusKehadiran::MenungguKonfirmasi, $peserta->fresh()->status_kehadiran);
        Queue::assertNothingPushed();
    }

    #[DataProvider('pesertaProvider')]
    public function test_laporan_undangan_dihapus_dan_tombol_teruskan_mengikuti_policy(Role $role, string $status): void
    {
        $user = User::factory()->create(['role' => $role, 'status_jabatan' => $status]);
        $undangan = $this->acara(true);
        UndanganPeserta::factory()->menghadiri()->create(['undangan_id' => $undangan->id, 'user_id' => $user->id]);
        $node = Disposisi::factory()->create(['surat_masuk_id' => $undangan->surat_masuk_id, 'kepada_user_id' => $user->id, 'wajib_dihadiri' => true]);
        $bolehMeneruskan = in_array($role, [Role::KepalaBidang, Role::KepalaSubBagian], true);
        $this->assertSame($bolehMeneruskan, $user->can('teruskan', $node));

        $page = $this->actingAs($user)->get(route('kehadiran.index'))->assertOk()
            ->assertDontSee('Isi Laporan Undangan')->assertDontSee('laporan-undangan');
        if ($bolehMeneruskan) {
            $page->assertSee('Teruskan Undangan');
        } else {
            $page->assertDontSee('Teruskan Undangan');
        }
        $this->get('/'.$user->viewPrefix().'/laporan-undangan/buat')->assertNotFound();
        $this->assertFalse(view()->exists($user->viewPrefix().'.laporan-undangan'));
    }

    public function test_view_kanonik_kehadiran_juga_menampilkan_alpa_dan_tombol_terkunci(): void
    {
        $peserta = UndanganPeserta::factory()->create(['undangan_id' => $this->acara()->id]);
        $this->actingAs($peserta->user);
        Carbon::setTestNow(Carbon::parse('2026-11-24 09:00:01', 'Asia/Makassar'));
        $html = view('kehadiran.index', ['undanganSaya' => collect([$peserta])])->render();
        $this->assertStringContainsString('Alpa', $html);
        $this->assertStringContainsString('data-kehadiran-terkunci', $html);
        $this->assertStringNotContainsString('name="alasan_tidak_hadir"', $html);
    }

    public function test_detail_undangan_dan_surat_menampilkan_status_alpa_tanpa_mengubah_data(): void
    {
        $undangan = $this->acara(true);
        $peserta = UndanganPeserta::factory()->create(['undangan_id' => $undangan->id]);
        Carbon::setTestNow(Carbon::parse('2026-11-24 09:00:01', 'Asia/Makassar'));
        foreach ([Role::Admin, Role::Arsiparis] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            foreach ([route('undangan.show', $undangan), route('surat-masuk.show', $undangan->surat_masuk_id)] as $url) {
                $this->get($url)->assertOk()->assertSee('Alpa')->assertSee('bg-red-50', false);
            }
        }
        $surat = $undangan->suratMasuk->load('undangan.pesertas.user', 'disposisiAwal');
        $this->assertStringContainsString('Alpa', view('surat-masuk.show', ['suratMasuk' => $surat])->render());
        $this->assertSame(StatusKehadiran::MenungguKonfirmasi, $peserta->fresh()->status_kehadiran);
    }

    public function test_konfirmasi_sebelumnya_tetap_tampil_dan_tidak_bisa_diubah_setelah_waktu_lewat(): void
    {
        $undangan = $this->acara();
        Carbon::setTestNow(Carbon::parse('2026-11-24 09:00:01', 'Asia/Makassar'));
        foreach ([StatusKehadiran::Menghadiri, StatusKehadiran::TidakMenghadiri] as $status) {
            $peserta = UndanganPeserta::factory()->create(['undangan_id' => $undangan->id, 'status_kehadiran' => $status]);
            $this->assertSame($status, $peserta->statusTampilan());
            $this->actingAs($peserta->user)->patch(route('kehadiran.konfirmasi', $peserta), ['status_kehadiran' => 'menghadiri'])->assertForbidden();
            $this->assertSame($status, $peserta->fresh()->status_kehadiran);
        }
    }

    public function test_filter_alpa_dan_menunggu_memakai_status_tampilan(): void
    {
        $user = User::factory()->create();
        $lama = $this->acara();
        $baru = Undangan::factory()->create(['tanggal_pelaksanaan' => '2026-11-25']);
        foreach ([$lama, $baru] as $undangan) {
            UndanganPeserta::factory()->create(['undangan_id' => $undangan->id, 'user_id' => $user->id]);
        }
        Carbon::setTestNow(Carbon::parse('2026-11-24 09:00:01', 'Asia/Makassar'));
        $this->actingAs($user)->get(route('kehadiran.index', ['status' => 'alpa']))->assertOk()
            ->assertViewHas('undanganSaya', fn ($rows) => $rows->count() === 1 && $rows->first()->undangan_id === $lama->id);
        $this->get(route('kehadiran.index', ['status' => 'menunggu_konfirmasi']))->assertOk()
            ->assertViewHas('undanganSaya', fn ($rows) => $rows->count() === 1 && $rows->first()->undangan_id === $baru->id);
    }

    public function test_reminder_manual_dan_job_yang_terlambat_dilewati_setelah_waktu_mulai(): void
    {
        Queue::fake();
        $undangan = $this->acara();
        $peserta = UndanganPeserta::factory()->create(['undangan_id' => $undangan->id]);
        $this->actingAs(User::factory()->create(['role' => Role::Arsiparis]));
        $this->post(route('undangan.reminder-kehadiran', $undangan))->assertRedirect();
        Queue::assertPushed(KirimNotifikasiWa::class, 1);

        Queue::fake();
        Carbon::setTestNow(Carbon::parse('2026-11-24 09:00:01', 'Asia/Makassar'));
        $this->post(route('undangan.reminder-kehadiran', $undangan))->assertRedirect();
        Queue::assertNothingPushed();
        $this->assertNull(app(WaNotifier::class)->reminderKehadiran($peserta));
        KirimNotifikasiWa::reminderKehadiran($peserta)->handle(app(WaNotifier::class));
        $this->assertDatabaseCount('wa_logs', 0);
    }
}
