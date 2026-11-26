<?php

namespace Tests\Feature;

use App\Enums\KategoriSurat;
use App\Enums\Role;
use App\Enums\SifatSurat;
use App\Enums\StatusDisposisi;
use App\Enums\StatusUser;
use App\Jobs\KirimNotifikasiWa;
use App\Models\Disposisi;
use App\Models\Instruksi;
use App\Models\SuratMasuk;
use App\Models\Undangan;
use App\Models\UndanganPeserta;
use App\Models\User;
use App\Models\WaLog;
use App\Services\Wa\WaGateway;
use App\Services\Wa\WaNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Mockery;
use RuntimeException;
use Tests\TestCase;

/**
 * Uji modul Notifikasi WhatsApp (Fase 6 / PRD Modul 4.7).
 *
 * Karena driver default adalah DummyWaGateway (selalu "berhasil"), status kirim
 * pada dasarnya ditentukan oleh ADA/TIDAKNYA nomor WA penerima:
 *   - punya nomor → gateway dipanggil → berhasil
 *   - nomor kosong → gateway di-skip → gagal (tetap tercatat)
 * UserFactory tidak mengisi no_whatsapp, jadi nomor di-set eksplisit bila perlu.
 */
class WaNotifikasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_kegagalan_enqueue_wa_tidak_membatalkan_pencatatan_surat(): void
    {
        Bus::partialMock()->shouldReceive('dispatch')->andThrow(new RuntimeException('Simulasi antrean tidak tersedia.'));
        $kadis = User::factory()->create(['role' => Role::KepalaDinas, 'no_whatsapp' => '08123456789']);

        $this->actingAs(User::factory()->create(['role' => Role::Arsiparis]))->post(route('surat-masuk.store'), [
            'nomor_surat_asal' => '005/UJI/2026',
            'tanggal_surat' => '2026-11-25',
            'tanggal_diterima' => '2026-11-25',
            'asal_instansi' => 'Instansi Uji',
            'perihal' => 'Surat untuk uji antrean',
            'diteruskan_ke' => $kadis->id,
        ])->assertRedirect(route('surat-masuk.index'))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('surat_masuks', 1);
        $this->assertDatabaseHas('wa_logs', ['user_id' => $kadis->id, 'status_kirim' => 'gagal', 'jenis_notifikasi' => 'surat_masuk_baru']);
    }

    public function test_job_wa_tidak_mengirim_ke_akun_yang_sudah_dinonaktifkan(): void
    {
        $gateway = Mockery::mock(WaGateway::class);
        $gateway->shouldNotReceive('kirim');
        $this->app->instance(WaGateway::class, $gateway);
        $penerima = User::factory()->create(['no_whatsapp' => '08123456789']);
        $node = Disposisi::factory()->create(['kepada_user_id' => $penerima->id]);
        $penerima->update(['status' => StatusUser::Nonaktif]);

        KirimNotifikasiWa::disposisiBaru($node)->handle(app(WaNotifier::class));

        $this->assertDatabaseHas('wa_logs', ['user_id' => $penerima->id, 'status_kirim' => 'gagal']);
    }

    // ---------- Helper ----------

    private function arsiparis(): User
    {
        return User::factory()->create(['role' => Role::Arsiparis]);
    }

    private function kadis(?string $wa = null): User
    {
        return User::factory()->create(['role' => Role::KepalaDinas, 'no_whatsapp' => $wa]);
    }

    private function sekretaris(?string $wa = null): User
    {
        return User::factory()->create(['role' => Role::Sekretaris, 'no_whatsapp' => $wa]);
    }

    private function kepalaBidang(?string $wa = null): User
    {
        return User::factory()->create(['role' => Role::KepalaBidang, 'no_whatsapp' => $wa]);
    }

    // ---------- Inti WaNotifier: pencatatan berhasil/gagal ----------

    public function test_notifier_mencatat_status_berhasil_saat_user_punya_nomor(): void
    {
        $penerima = User::factory()->create(['no_whatsapp' => '08123456789']);
        $disposisi = Disposisi::factory()->create(['kepada_user_id' => $penerima->id]);

        app(WaNotifier::class)->disposisiBaru($disposisi);

        $this->assertDatabaseHas('wa_logs', [
            'user_id' => $penerima->id,
            'nomor_tujuan' => '628123456789',
            'jenis_notifikasi' => 'disposisi_baru',
            'status_kirim' => 'berhasil',
        ]);
    }

    public function test_notifier_mencatat_status_gagal_saat_nomor_kosong(): void
    {
        // UserFactory default: no_whatsapp = null.
        $penerima = User::factory()->create(['no_whatsapp' => null]);
        $disposisi = Disposisi::factory()->create(['kepada_user_id' => $penerima->id]);

        app(WaNotifier::class)->disposisiBaru($disposisi);

        // Tetap tercatat, dengan nomor placeholder '-' (kolom NOT NULL) & status gagal.
        $this->assertDatabaseHas('wa_logs', [
            'user_id' => $penerima->id,
            'nomor_tujuan' => '-',
            'status_kirim' => 'gagal',
        ]);
    }

    // ---------- Trigger a: surat masuk baru → WA ke Kadis ----------

    public function test_surat_masuk_yang_diteruskan_ke_kadis_memicu_wa(): void
    {
        $arsiparis = $this->arsiparis();
        $kadis = $this->kadis('08155500001');

        $this->actingAs($arsiparis)->post(route('surat-masuk.store'), [
            'nomor_surat_asal' => '005/UND/2026',
            'tanggal_surat' => '2026-09-01',
            'tanggal_diterima' => '2026-09-02',
            'asal_instansi' => 'Pemkot Samarinda',
            'perihal' => 'Undangan rapat koordinasi',
            'kategori' => KategoriSurat::Umum->value,
            'diteruskan_ke' => $kadis->id,
        ])->assertRedirect(route('surat-masuk.index'));

        $this->assertDatabaseHas('wa_logs', [
            'user_id' => $kadis->id,
            'nomor_tujuan' => '628155500001',
            'jenis_notifikasi' => 'surat_masuk_baru',
            'status_kirim' => 'berhasil',
        ]);
    }

    public function test_surat_masuk_tanpa_tujuan_tidak_memicu_wa(): void
    {
        $arsiparis = $this->arsiparis();

        $this->actingAs($arsiparis)->post(route('surat-masuk.store'), [
            'nomor_surat_asal' => '006/UND/2026',
            'tanggal_surat' => '2026-09-01',
            'tanggal_diterima' => '2026-09-02',
            'asal_instansi' => 'Pemkot Samarinda',
            'perihal' => 'Surat biasa tanpa tujuan',
            'kategori' => KategoriSurat::Umum->value,
            // diteruskan_ke sengaja dikosongkan
        ])->assertRedirect(route('surat-masuk.index'));

        // Tak ada tujuan Kadis → tak ada notifikasi yang dikirim/dicatat.
        $this->assertDatabaseCount('wa_logs', 0);
    }

    // ---------- Trigger b: disposisi baru/diteruskan → WA ke penerima ----------

    public function test_disposisi_awal_memicu_wa_ke_penerima(): void
    {
        $kadis = $this->kadis();
        $sekretaris = $this->sekretaris('08155500002');
        $instruksi = Instruksi::factory()->count(2)->create();
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);

        $this->actingAs($kadis)->post(route('disposisi.store', $surat), [
            'sifat_surat' => SifatSurat::Penting->value,
            'kepada_user_id' => $sekretaris->id,
            'catatan_arahan' => 'Segera tindak lanjuti.',
            'instruksi' => $instruksi->pluck('id')->all(),
        ])->assertRedirect(route('surat-masuk.disposisi', $surat));

        $this->assertDatabaseHas('wa_logs', [
            'user_id' => $sekretaris->id,
            'nomor_tujuan' => '628155500002',
            'jenis_notifikasi' => 'disposisi_baru',
            'status_kirim' => 'berhasil',
        ]);
    }

    public function test_penerusan_disposisi_memicu_wa_ke_penerima_baru(): void
    {
        $kadis = $this->kadis();
        $sekretaris = $this->sekretaris();
        $kabid = $this->kepalaBidang('08155500003');
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);
        $awal = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $sekretaris->id,
        ]);

        $this->actingAs($sekretaris)->post(route('disposisi.teruskan.store', $awal), ['instruksi' => [Instruksi::factory()->create()->id],
            'kepada_user_id' => $kabid->id,
            'catatan_arahan' => 'Mohon ditindaklanjuti.',
        ])->assertRedirect(route('surat-masuk.disposisi', $surat->id));

        $this->assertDatabaseHas('wa_logs', [
            'user_id' => $kabid->id,
            'nomor_tujuan' => '628155500003',
            'jenis_notifikasi' => 'disposisi_baru',
            'status_kirim' => 'berhasil',
        ]);
    }

    // ---------- Trigger c: reminder kehadiran (manual, Arsiparis) ----------

    public function test_reminder_kehadiran_hanya_dikirim_ke_yang_belum_konfirmasi(): void
    {
        $undangan = Undangan::factory()->create();

        $sudah = User::factory()->create(['no_whatsapp' => '08155501000']);
        $belumPunyaWa = User::factory()->create(['no_whatsapp' => '08155502000']);
        $belumTanpaWa = User::factory()->create(['no_whatsapp' => null]);

        UndanganPeserta::factory()->menghadiri()->create(['undangan_id' => $undangan->id, 'user_id' => $sudah->id]);
        UndanganPeserta::factory()->create(['undangan_id' => $undangan->id, 'user_id' => $belumPunyaWa->id]);
        UndanganPeserta::factory()->create(['undangan_id' => $undangan->id, 'user_id' => $belumTanpaWa->id]);

        $this->actingAs($this->arsiparis())
            ->post(route('undangan.reminder-kehadiran', $undangan))
            ->assertSessionHas('status');

        // Hanya 2 peserta "menunggu konfirmasi" yang dikirimi (yang sudah menghadiri di-skip).
        $this->assertDatabaseCount('wa_logs', 2);
        $this->assertDatabaseHas('wa_logs', [
            'user_id' => $belumPunyaWa->id,
            'jenis_notifikasi' => 'reminder_kehadiran',
            'status_kirim' => 'berhasil',
        ]);
        $this->assertDatabaseHas('wa_logs', [
            'user_id' => $belumTanpaWa->id,
            'jenis_notifikasi' => 'reminder_kehadiran',
            'status_kirim' => 'gagal',
        ]);
        $this->assertDatabaseMissing('wa_logs', ['user_id' => $sudah->id]);
    }

    public function test_non_arsiparis_tidak_bisa_kirim_reminder_kehadiran(): void
    {
        $undangan = Undangan::factory()->create();

        $this->actingAs($this->sekretaris())
            ->post(route('undangan.reminder-kehadiran', $undangan))
            ->assertForbidden();

        $this->assertDatabaseCount('wa_logs', 0);
    }

    // ---------- Trigger d: reminder laporan (manual, pengirim node) ----------

    public function test_pengirim_node_bisa_kirim_reminder_laporan(): void
    {
        $sekretaris = $this->sekretaris();
        $kabid = $this->kepalaBidang('08155503000');
        $disposisi = Disposisi::factory()->create([
            'dari_user_id' => $sekretaris->id,
            'kepada_user_id' => $kabid->id,
            'status' => StatusDisposisi::Diteruskan,
        ]);

        $this->actingAs($sekretaris)
            ->post(route('disposisi.reminder-laporan', $disposisi))
            ->assertSessionHas('status');

        // Pengingat dikirim ke PENERIMA node (kabid), bukan ke pengirim.
        $this->assertDatabaseHas('wa_logs', [
            'user_id' => $kabid->id,
            'nomor_tujuan' => '628155503000',
            'jenis_notifikasi' => 'reminder_laporan',
            'status_kirim' => 'berhasil',
        ]);
    }

    public function test_bukan_pengirim_node_tidak_bisa_kirim_reminder_laporan(): void
    {
        $sekretaris = $this->sekretaris();
        $kabid = $this->kepalaBidang();
        $disposisi = Disposisi::factory()->create([
            'dari_user_id' => $sekretaris->id,
            'kepada_user_id' => $kabid->id,
        ]);

        // Penerima node (kabid) bukan pengirim → tak boleh mengingatkan.
        $this->actingAs($kabid)
            ->post(route('disposisi.reminder-laporan', $disposisi))
            ->assertForbidden();

        $this->assertDatabaseCount('wa_logs', 0);
    }

    public function test_reminder_laporan_ditolak_bila_node_sudah_selesai(): void
    {
        $sekretaris = $this->sekretaris();
        $kabid = $this->kepalaBidang();
        $disposisi = Disposisi::factory()->create([
            'dari_user_id' => $sekretaris->id,
            'kepada_user_id' => $kabid->id,
            'status' => StatusDisposisi::Selesai,
        ]);

        // Node sudah Selesai → tak perlu diingatkan lagi.
        $this->actingAs($sekretaris)
            ->post(route('disposisi.reminder-laporan', $disposisi))
            ->assertForbidden();

        $this->assertDatabaseCount('wa_logs', 0);
    }

    // ---------- Riwayat log WA ----------

    public function test_arsiparis_bisa_melihat_riwayat_wa(): void
    {
        WaLog::factory()->berhasil()->create([
            'nomor_tujuan' => '628155504000',
            'waktu_kirim' => now(),
        ]);

        $this->actingAs($this->arsiparis())
            ->get(route('wa-log.index'))
            ->assertOk()
            ->assertViewIs(view()->exists('admin.log-whatsapp') ? 'admin.log-whatsapp' : 'wa-log.index')
            ->assertSee('628155504000')
            ->assertSee('WITA');
    }

    public function test_non_arsiparis_tidak_bisa_melihat_riwayat_wa(): void
    {
        $this->actingAs($this->sekretaris())
            ->get(route('wa-log.index'))
            ->assertForbidden();
    }

    public function test_pengingat_antrian_tidak_dikirim_setelah_tugas_selesai(): void
    {
        $node = Disposisi::factory()->create(['status' => StatusDisposisi::Selesai]);
        KirimNotifikasiWa::reminderLaporan($node)->handle(app(WaNotifier::class));

        $this->assertDatabaseCount('wa_logs', 0);
    }

    public function test_pengingat_undangan_rahasia_tidak_membocorkan_nama_acara(): void
    {
        $surat = SuratMasuk::factory()->create(['sifat_surat' => SifatSurat::Rahasia]);
        $undangan = Undangan::factory()->create([
            'surat_masuk_id' => $surat->id,
            'nama_acara' => 'Agenda rahasia jangan dikirim',
            'tanggal_pelaksanaan' => now()->addDay()->toDateString(),
        ]);
        $peserta = UndanganPeserta::factory()->create(['undangan_id' => $undangan->id]);

        $log = app(WaNotifier::class)->reminderKehadiran($peserta);
        $this->assertNotNull($log);
        $this->assertStringNotContainsString('Agenda rahasia jangan dikirim', $log->isi_pesan);
    }
}
