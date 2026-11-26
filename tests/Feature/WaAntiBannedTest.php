<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\SifatSurat;
use App\Enums\StatusDisposisi;
use App\Jobs\KirimNotifikasiWa;
use App\Models\Disposisi;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Models\WaLog;
use App\Services\Wa\WaCircuitBreaker;
use App\Services\Wa\WaGateway;
use App\Services\Wa\WaNotifier;
use App\Support\NomorWhatsapp;
use Illuminate\Foundation\DevCommands;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * Uji fitur anti-banned WhatsApp Gateway (Fonnte).
 *
 * Mencakup: normalisasi nomor, validasi, circuit breaker, batas harian,
 * masking surat rahasia, rate-limited queue, dan staggered dispatch.
 */
class WaAntiBannedTest extends TestCase
{
    use RefreshDatabase;

    // ====================================================================
    // NomorWhatsapp: normalisasi & validasi
    // ====================================================================

    public function test_normalisasi_format_08(): void
    {
        $this->assertSame('6281234567890', NomorWhatsapp::normalisasi('081234567890'));
    }

    public function test_normalisasi_format_plus62(): void
    {
        $this->assertSame('6281234567890', NomorWhatsapp::normalisasi('+62 812-3456-7890'));
    }

    public function test_normalisasi_format_62(): void
    {
        $this->assertSame('62812345678', NomorWhatsapp::normalisasi('62812345678'));
    }

    public function test_normalisasi_format_8xxx(): void
    {
        $this->assertSame('628123456789', NomorWhatsapp::normalisasi('8123456789'));
    }

    public function test_normalisasi_null_dan_kosong(): void
    {
        $this->assertNull(NomorWhatsapp::normalisasi(null));
        $this->assertNull(NomorWhatsapp::normalisasi(''));
        $this->assertNull(NomorWhatsapp::normalisasi('   '));
    }

    public function test_valid_nomor_benar(): void
    {
        $this->assertTrue(NomorWhatsapp::valid('6281234567890'));
        $this->assertTrue(NomorWhatsapp::valid('628123456789'));
    }

    public function test_valid_nomor_salah(): void
    {
        $this->assertFalse(NomorWhatsapp::valid('0812345'));     // masih format 08
        $this->assertFalse(NomorWhatsapp::valid('abc'));
        $this->assertFalse(NomorWhatsapp::valid(null));
        $this->assertFalse(NomorWhatsapp::valid(''));
        $this->assertFalse(NomorWhatsapp::valid('123'));         // tidak awali 62
    }

    // ====================================================================
    // User model mutator
    // ====================================================================

    public function test_user_model_menormalisasi_no_whatsapp_saat_disimpan(): void
    {
        $user = User::factory()->create(['no_whatsapp' => '081234567890']);

        $this->assertSame('6281234567890', $user->fresh()->no_whatsapp);
    }

    public function test_user_model_menyimpan_null_saat_nomor_kosong(): void
    {
        $user = User::factory()->create(['no_whatsapp' => null]);

        $this->assertNull($user->fresh()->no_whatsapp);
    }

    // ====================================================================
    // Circuit breaker
    // ====================================================================

    public function test_circuit_breaker_mengizinkan_saat_normal(): void
    {
        $cb = new WaCircuitBreaker;

        $this->assertNull($cb->bolehKirim());
    }

    public function test_circuit_breaker_aktif_setelah_n_kegagalan_beruntun(): void
    {
        config(['saras.wa.circuit_breaker_threshold' => 3]);

        $cb = new WaCircuitBreaker;
        $cb->catatHasil(false);
        $cb->catatHasil(false);

        // Belum tercapai threshold
        $this->assertNull($cb->bolehKirim());

        // Kegagalan ke-3 → aktifkan breaker
        $cb->catatHasil(false);

        $this->assertNotNull($cb->bolehKirim());
        $this->assertStringContainsString('Circuit breaker', $cb->bolehKirim());
    }

    public function test_circuit_breaker_direset_setelah_berhasil(): void
    {
        config(['saras.wa.circuit_breaker_threshold' => 3]);

        $cb = new WaCircuitBreaker;
        $cb->catatHasil(false);
        $cb->catatHasil(false);

        // Berhasil → reset counter
        $cb->catatHasil(true);

        // Harus mulai dari nol lagi
        $cb->catatHasil(false);
        $cb->catatHasil(false);
        $this->assertNull($cb->bolehKirim());
    }

    // ====================================================================
    // Batas harian
    // ====================================================================

    public function test_batas_harian_memblokir_saat_melebihi_kuota(): void
    {
        config(['saras.wa.max_per_day' => 2]);

        // Simulasi 2 pesan berhasil hari ini.
        WaLog::factory()->berhasil()->count(2)->create(['waktu_kirim' => now()]);

        $cb = new WaCircuitBreaker;

        $this->assertNotNull($cb->bolehKirim());
        $this->assertStringContainsString('Batas harian', $cb->bolehKirim());
    }

    public function test_batas_harian_tidak_menghitung_pesan_kemarin(): void
    {
        config(['saras.wa.max_per_day' => 2]);

        // Pesan kemarin tidak dihitung.
        WaLog::factory()->berhasil()->count(2)->create(['waktu_kirim' => now()->subDay()]);

        $cb = new WaCircuitBreaker;

        $this->assertNull($cb->bolehKirim());
    }

    // ====================================================================
    // WaNotifier: nomor tidak valid → gagal, tidak retry
    // ====================================================================

    public function test_notifier_tidak_mengirim_ke_nomor_tidak_valid(): void
    {
        // Nomor 123 bukan format 62xxx → harus gagal tanpa menghubungi gateway.
        $user = User::factory()->create();
        // Set langsung di DB agar bypass mutator (simulasi data lama)
        User::withoutEvents(fn () => User::where('id', $user->id)->update(['no_whatsapp' => '123']));
        $user->refresh();

        $disposisi = Disposisi::factory()->create(['kepada_user_id' => $user->id]);

        app(WaNotifier::class)->disposisiBaru($disposisi);

        $this->assertDatabaseHas('wa_logs', [
            'user_id' => $user->id,
            'status_kirim' => 'gagal',
        ]);

        // Pastikan prefix [Nomor tidak valid] ada di isi pesan.
        $log = WaLog::where('user_id', $user->id)->first();
        $this->assertStringContainsString('[Nomor tidak valid]', $log->isi_pesan);
    }

    // ====================================================================
    // Surat RAHASIA: masking perihal & catatan
    // ====================================================================

    public function test_disposisi_rahasia_tidak_memuat_perihal_dan_catatan(): void
    {
        $kadis = User::factory()->create(['role' => Role::KepalaDinas]);
        $penerima = User::factory()->create([
            'role' => Role::Sekretaris,
            'no_whatsapp' => '08155500099',
        ]);

        $surat = SuratMasuk::factory()->create([
            'diteruskan_ke' => $kadis->id,
            'perihal' => 'Rapat Rahasia Strategis',
            'sifat_surat' => SifatSurat::Rahasia,
        ]);

        $disposisi = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $penerima->id,
            'catatan_arahan' => 'Harap segera ditangani.',
        ]);

        app(WaNotifier::class)->disposisiBaru($disposisi);

        $log = WaLog::where('user_id', $penerima->id)->first();
        $this->assertNotNull($log);
        $this->assertStringContainsString('RAHASIA', $log->isi_pesan);
        $this->assertStringNotContainsString('Rapat Rahasia Strategis', $log->isi_pesan);
        $this->assertStringNotContainsString('Harap segera ditangani.', $log->isi_pesan);
    }

    public function test_reminder_laporan_rahasia_tidak_memuat_perihal(): void
    {
        $penerima = User::factory()->create([
            'role' => Role::KepalaBidang,
            'no_whatsapp' => '08155500088',
        ]);

        $surat = SuratMasuk::factory()->create([
            'perihal' => 'Audit Internal Sangat Rahasia',
            'sifat_surat' => SifatSurat::Rahasia,
        ]);

        $disposisi = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'kepada_user_id' => $penerima->id,
            'status' => StatusDisposisi::Diteruskan,
        ]);

        app(WaNotifier::class)->reminderLaporan($disposisi);

        $log = WaLog::where('user_id', $penerima->id)->first();
        $this->assertNotNull($log);
        $this->assertStringContainsString('RAHASIA', $log->isi_pesan);
        $this->assertStringNotContainsString('Audit Internal Sangat Rahasia', $log->isi_pesan);
    }

    public function test_surat_masuk_rahasia_tidak_memuat_perihal(): void
    {
        $kadis = User::factory()->create([
            'role' => Role::KepalaDinas,
            'no_whatsapp' => '08155500077',
        ]);

        $surat = SuratMasuk::factory()->create([
            'diteruskan_ke' => $kadis->id,
            'perihal' => 'Pejabat Tertentu Rahasia',
            'sifat_surat' => SifatSurat::Rahasia,
        ]);

        app(WaNotifier::class)->suratMasukBaru($surat);

        $log = WaLog::where('user_id', $kadis->id)->first();
        $this->assertNotNull($log);
        $this->assertStringContainsString('RAHASIA', $log->isi_pesan);
        $this->assertStringNotContainsString('Pejabat Tertentu Rahasia', $log->isi_pesan);
    }

    // ====================================================================
    // Queue: job dikirim ke queue 'wa' dengan RateLimited middleware
    // ====================================================================

    public function test_composer_dev_mendengarkan_antrean_wa_dan_mengizinkan_release_rate_limit(): void
    {
        $this->artisan('dev:list')->assertSuccessful();
        $queues = collect(DevCommands::commands())->where('name', 'queue')->values();

        $this->assertCount(1, $queues);
        $this->assertStringContainsString('--queue=wa,default', $queues[0]['command']);
        $this->assertStringContainsString('--tries=0', $queues[0]['command']);
        $this->assertStringContainsString('--timeout=30', $queues[0]['command']);
    }

    public function test_worker_database_memproses_wa_dan_mencoba_lagi_setelah_rate_limit(): void
    {
        $this->freezeTime();
        config([
            'queue.default' => 'database',
            'queue.connections.database.connection' => 'sqlite',
            'saras.wa.queue' => true,
            'saras.wa.rate_limit_per_minute' => 1,
        ]);
        $penerima = User::factory()->create(['no_whatsapp' => '08123456789']);
        $nodes = Disposisi::factory()->count(2)->create(['kepada_user_id' => $penerima->id]);
        foreach ($nodes as $node) {
            KirimNotifikasiWa::disposisiBaru($node)->kirim();
        }
        $this->assertDatabaseCount('jobs', 2);
        $this->assertDatabaseHas('jobs', ['queue' => 'wa']);
        $options = ['connection' => 'database', '--once' => true, '--queue' => 'wa,default', '--tries' => 0, '--timeout' => 30];

        $this->artisan('queue:work', $options)->assertSuccessful();
        $this->assertDatabaseCount('jobs', 1);
        $this->assertDatabaseCount('wa_logs', 1);
        $this->assertDatabaseHas('wa_logs', ['user_id' => $penerima->id, 'status_kirim' => 'berhasil']);

        // Job kedua dilepas tanpa kegagalan karena kuota menit ini telah habis.
        $this->artisan('queue:work', $options)->assertSuccessful();
        $this->assertDatabaseHas('jobs', ['queue' => 'wa', 'attempts' => 1, 'reserved_at' => null]);
        $this->assertDatabaseCount('wa_logs', 1);
        $this->assertDatabaseCount('failed_jobs', 0);

        $this->travel(2)->minutes();
        $this->artisan('queue:work', $options)->assertSuccessful();
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('wa_logs', 2);
        $this->assertDatabaseCount('failed_jobs', 0);
    }

    public function test_job_dikirim_ke_queue_wa(): void
    {
        Queue::fake();

        $disposisi = Disposisi::factory()->create();
        KirimNotifikasiWa::disposisiBaru($disposisi)->kirim();

        Queue::assertPushed(KirimNotifikasiWa::class, function ($job) {
            return $job->queue === 'wa';
        });
    }

    public function test_job_memiliki_rate_limited_middleware(): void
    {
        $disposisi = Disposisi::factory()->create();
        $job = KirimNotifikasiWa::disposisiBaru($disposisi);

        $middleware = $job->middleware();
        $this->assertCount(1, $middleware);
        $this->assertInstanceOf(RateLimited::class, $middleware[0]);
    }

    public function test_staggered_delay_pada_reminder_massal(): void
    {
        Queue::fake();
        config(['saras.wa.stagger_delay_seconds' => 5]);

        $disposisi1 = Disposisi::factory()->create();
        $disposisi2 = Disposisi::factory()->create();

        // Simulasi dispatch dengan delay berbeda
        KirimNotifikasiWa::reminderLaporan($disposisi1)->kirim(0);
        KirimNotifikasiWa::reminderLaporan($disposisi2)->kirim(5);

        Queue::assertPushed(KirimNotifikasiWa::class, 2);

        // Job kedua harus punya delay
        Queue::assertPushed(KirimNotifikasiWa::class, function ($job) {
            return $job->delay !== null;
        });
    }

    // ====================================================================
    // Http::fake — Fonnte gateway
    // ====================================================================

    public function test_fonnte_gateway_mengirim_via_http(): void
    {
        Http::fake([
            'api.fonnte.com/*' => Http::response(['status' => true], 200),
        ]);

        config([
            'saras.wa.driver' => 'fonnte',
            'saras.wa.token' => 'test-token',
            'saras.wa.endpoint' => 'https://api.fonnte.com/send',
        ]);

        // Rebind gateway setelah config berubah.
        $this->app->forgetInstance(WaGateway::class);

        $penerima = User::factory()->create([
            'no_whatsapp' => '08155500055',
        ]);
        $disposisi = Disposisi::factory()->create(['kepada_user_id' => $penerima->id]);

        app(WaNotifier::class)->disposisiBaru($disposisi);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'api.fonnte.com')
                && $request->hasHeader('Authorization', 'test-token');
        });

        $this->assertDatabaseHas('wa_logs', [
            'user_id' => $penerima->id,
            'status_kirim' => 'berhasil',
        ]);
    }

    public function test_fonnte_gateway_gagal_dicatat_sebagai_gagal(): void
    {
        Http::fake([
            'api.fonnte.com/*' => Http::response(['status' => false], 200),
        ]);

        config([
            'saras.wa.driver' => 'fonnte',
            'saras.wa.token' => 'test-token',
            'saras.wa.endpoint' => 'https://api.fonnte.com/send',
        ]);

        $this->app->forgetInstance(WaGateway::class);

        $penerima = User::factory()->create([
            'no_whatsapp' => '08155500066',
        ]);
        $disposisi = Disposisi::factory()->create(['kepada_user_id' => $penerima->id]);

        app(WaNotifier::class)->disposisiBaru($disposisi);

        $this->assertDatabaseHas('wa_logs', [
            'user_id' => $penerima->id,
            'status_kirim' => 'gagal',
        ]);
    }

    // ====================================================================
    // Circuit breaker terintegrasi dengan WaNotifier
    // ====================================================================

    public function test_circuit_breaker_memblokir_pengiriman_di_notifier(): void
    {
        // Aktifkan circuit breaker secara manual lewat cache.
        Cache::put('wa_circuit_breaker_open', true, now()->addMinutes(30));

        $penerima = User::factory()->create(['no_whatsapp' => '08155500044']);
        $disposisi = Disposisi::factory()->create(['kepada_user_id' => $penerima->id]);

        app(WaNotifier::class)->disposisiBaru($disposisi);

        $log = WaLog::where('user_id', $penerima->id)->first();
        $this->assertNotNull($log);
        $this->assertSame('gagal', $log->status_kirim->value);
        $this->assertStringContainsString('[Diblokir]', $log->isi_pesan);
    }
}
