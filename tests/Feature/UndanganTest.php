<?php

namespace Tests\Feature;

use App\Enums\KategoriSurat;
use App\Enums\Role;
use App\Enums\StatusKehadiran;
use App\Models\SuratMasuk;
use App\Models\Undangan;
use App\Models\UndanganPeserta;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UndanganTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dan_arsiparis_tidak_bisa_ditambahkan_sebagai_peserta_baru(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        foreach ([Role::Admin, Role::Arsiparis] as $role) {
            $pegawai = User::factory()->create(['role' => $role]);
            $payload = $this->payloadOffline() + ['peserta' => [$pegawai->id]];
            $surat = SuratMasuk::factory()->create(['kategori' => KategoriSurat::Undangan]);
            foreach ([route('undangan.store-mandiri'), route('undangan.lengkapi.store', $surat)] as $url) {
                $this->post($url, $payload)->assertSessionHasErrors('peserta');
            }
        }

        $this->assertDatabaseCount('undangans', 0);
        $this->assertDatabaseCount('undangan_pesertas', 0);
    }

    // ---------- Helper ----------

    private function arsiparis(): User
    {
        return User::factory()->create(['role' => Role::Arsiparis]);
    }

    /** Surat masuk berkategori undangan, siap dibuatkan detail undangan. */
    private function suratUndangan(): SuratMasuk
    {
        return SuratMasuk::factory()->create(['kategori' => KategoriSurat::Undangan]);
    }

    /**
     * Payload detail acara offline yang valid.
     *
     * @return array<string, mixed>
     */
    private function payloadOffline(): array
    {
        return [
            'nama_acara' => 'Rapat Koordinasi Bulanan',
            'tanggal_pelaksanaan' => now('Asia/Makassar')->addDay()->toDateString(),
            'waktu_mulai' => '09:00',
            'tempat_acara' => 'Aula Disperkim',
            'jenis_pelaksanaan' => 'offline',
            'diteruskan_ke' => User::factory()->create(['role' => Role::KepalaDinas])->id,
        ];
    }

    // ---------- Pembuatan undangan (Arsiparis) ----------

    public function test_arsiparis_bisa_membuat_detail_undangan(): void
    {
        $arsiparis = $this->arsiparis();
        $surat = $this->suratUndangan();

        $response = $this->actingAs($arsiparis)
            ->post(route('undangan.lengkapi.store', $surat), $this->payloadOffline());

        $response->assertRedirect(route('surat-masuk.show', $surat));

        $this->assertDatabaseHas('undangans', [
            'surat_masuk_id' => $surat->id,
            'nama_acara' => 'Rapat Koordinasi Bulanan',
            'jenis_pelaksanaan' => 'offline',
        ]);

        // Hanya Kadis tujuan tercatat dengan status awal menunggu konfirmasi.
        $this->assertDatabaseCount('undangan_pesertas', 1);
        $this->assertDatabaseHas('undangan_pesertas', [
            'user_id' => Undangan::firstOrFail()->diteruskan_ke,
            'status_kehadiran' => StatusKehadiran::MenungguKonfirmasi->value,
        ]);
    }

    public function test_membuat_undangan_online_menyimpan_detail_daring(): void
    {
        $arsiparis = $this->arsiparis();
        $surat = $this->suratUndangan();

        $this->actingAs($arsiparis)
            ->post(route('undangan.lengkapi.store', $surat), [
                'nama_acara' => 'Webinar Tata Ruang',
                'tanggal_pelaksanaan' => now('Asia/Makassar')->addDay()->toDateString(),
                'waktu_mulai' => '13:30',
                'tempat_acara' => 'Daring',
                'jenis_pelaksanaan' => 'online',
                'nama_platform' => 'Zoom',
                'link_acara' => 'https://zoom.us/j/123456',
                'meeting_id' => '123 4567 8900',
                'passcode' => 'ab12',
                'diteruskan_ke' => User::factory()->create(['role' => Role::KepalaDinas])->id,
            ])
            ->assertRedirect(route('surat-masuk.show', $surat));

        $this->assertDatabaseHas('undangans', [
            'surat_masuk_id' => $surat->id,
            'jenis_pelaksanaan' => 'online',
            'nama_platform' => 'Zoom',
            'link_acara' => 'https://zoom.us/j/123456',
        ]);
    }

    public function test_field_daring_dibersihkan_saat_offline(): void
    {
        $arsiparis = $this->arsiparis();
        $surat = $this->suratUndangan();

        // Kirim jenis offline TAPI menyertakan field daring → harus diabaikan (null).
        $payload = $this->payloadOffline();
        $payload['nama_platform'] = 'Zoom';
        $payload['link_acara'] = 'https://zoom.us/j/999';

        $this->actingAs($arsiparis)->post(route('undangan.lengkapi.store', $surat), $payload);

        $this->assertDatabaseHas('undangans', [
            'surat_masuk_id' => $surat->id,
            'jenis_pelaksanaan' => 'offline',
            'nama_platform' => null,
            'link_acara' => null,
        ]);
    }

    public function test_undangan_online_wajib_isi_platform_dan_link(): void
    {
        $arsiparis = $this->arsiparis();
        $surat = $this->suratUndangan();

        $this->actingAs($arsiparis)
            ->post(route('undangan.lengkapi.store', $surat), [
                'nama_acara' => 'Webinar',
                'tanggal_pelaksanaan' => now('Asia/Makassar')->addDay()->toDateString(),
                'waktu_mulai' => '13:30',
                'tempat_acara' => 'Daring',
                'jenis_pelaksanaan' => 'online',
                // nama_platform & link_acara sengaja dikosongkan
                'diteruskan_ke' => User::factory()->create(['role' => Role::KepalaDinas])->id,
            ])
            ->assertSessionHasErrors(['nama_platform', 'link_acara']);

        $this->assertDatabaseCount('undangans', 0);
    }

    public function test_undangan_wajib_diteruskan_ke_kadis(): void
    {
        $arsiparis = $this->arsiparis();
        $surat = $this->suratUndangan();

        $this->actingAs($arsiparis)
            ->post(route('undangan.lengkapi.store', $surat), array_diff_key($this->payloadOffline(), ['diteruskan_ke' => true]))
            ->assertSessionHasErrors('diteruskan_ke');

        $this->assertDatabaseCount('undangans', 0);
    }

    // ---------- Precondition surat ----------

    public function test_surat_umum_tidak_bisa_dibuatkan_undangan(): void
    {
        $arsiparis = $this->arsiparis();
        $surat = SuratMasuk::factory()->create(['kategori' => KategoriSurat::Umum]);

        $this->actingAs($arsiparis)
            ->get(route('undangan.lengkapi', $surat))
            ->assertRedirect(route('surat-masuk.show', $surat))
            ->assertSessionHas('error');
    }

    public function test_tidak_bisa_membuat_undangan_dua_kali(): void
    {
        $arsiparis = $this->arsiparis();
        $surat = $this->suratUndangan();
        Undangan::factory()->create(['surat_masuk_id' => $surat->id]);

        // Walau payload valid, controller menolak karena undangan sudah ada.
        $this->actingAs($arsiparis)
            ->post(route('undangan.lengkapi.store', $surat), $this->payloadOffline())
            ->assertRedirect(route('surat-masuk.show', $surat))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('undangans', 1); // tidak bertambah
    }

    // ---------- Otorisasi role ----------

    public function test_non_arsiparis_tidak_bisa_membuat_undangan(): void
    {
        $kadis = User::factory()->create(['role' => Role::KepalaDinas]);
        $surat = $this->suratUndangan();

        $this->actingAs($kadis)
            ->get(route('undangan.lengkapi', $surat))
            ->assertForbidden();

        $this->actingAs($kadis)
            ->post(route('undangan.lengkapi.store', $surat), $this->payloadOffline())
            ->assertForbidden();
    }

    // ---------- Ubah undangan + sinkronisasi peserta ----------

    public function test_ubah_undangan_menolak_sinkronisasi_peserta_oleh_arsiparis(): void
    {
        $arsiparis = $this->arsiparis();
        $undangan = Undangan::factory()->denganSurat()->create();
        $pesertaA = User::factory()->create();
        $pesertaB = User::factory()->create();
        $pesertaC = User::factory()->create();

        // A sudah konfirmasi menghadiri; B masih menunggu.
        $rowA = UndanganPeserta::factory()->menghadiri()->create([
            'undangan_id' => $undangan->id,
            'user_id' => $pesertaA->id,
        ]);
        $rowB = UndanganPeserta::factory()->create([
            'undangan_id' => $undangan->id,
            'user_id' => $pesertaB->id,
        ]);

        // Pertahankan A, buang B, tambah C.
        $this->actingAs($arsiparis)
            ->put(route('undangan.update', $undangan), [
                'nama_acara' => $undangan->nama_acara,
                'tanggal_pelaksanaan' => $undangan->tanggal_pelaksanaan->format('Y-m-d'),
                'waktu_mulai' => substr((string) $undangan->waktu_mulai, 0, 5),
                'tempat_acara' => $undangan->tempat_acara,
                'jenis_pelaksanaan' => 'offline',
                'peserta' => [$pesertaA->id, $pesertaC->id],
            ])
            ->assertSessionHasErrors('peserta');

        // A: konfirmasi utuh (tidak ter-reset).
        $this->assertSame(StatusKehadiran::Menghadiri, $rowA->fresh()->status_kehadiran);
        // B tetap terdaftar; C tidak ditambahkan karena seluruh perubahan ditolak.
        $this->assertDatabaseHas('undangan_pesertas', ['id' => $rowB->id]);
        $this->assertDatabaseMissing('undangan_pesertas', [
            'undangan_id' => $undangan->id,
            'user_id' => $pesertaC->id,
            'status_kehadiran' => StatusKehadiran::MenungguKonfirmasi->value,
        ]);
        $this->assertDatabaseCount('undangan_pesertas', 2);
    }

    public function test_ubah_undangan_tanpa_surat_kembali_ke_daftar_undangan(): void
    {
        $arsiparis = $this->arsiparis();
        $undangan = Undangan::factory()->create(['nama_acara' => 'Agenda Mandiri']);
        $this->actingAs($arsiparis)
            ->put(route('undangan.update', $undangan), [
                'nama_acara' => 'Agenda Mandiri Diubah',
                'tanggal_pelaksanaan' => $undangan->tanggal_pelaksanaan->format('Y-m-d'),
                'waktu_mulai' => substr((string) $undangan->waktu_mulai, 0, 5),
                'tempat_acara' => $undangan->tempat_acara,
                'jenis_pelaksanaan' => 'offline',
            ])
            ->assertRedirect(route('undangan.index'));

        $this->assertDatabaseHas('undangans', [
            'id' => $undangan->id,
            'surat_masuk_id' => null,
            'nama_acara' => 'Agenda Mandiri Diubah',
        ]);
    }

    // ---------- Undangan Saya (peserta) ----------

    public function test_peserta_melihat_undangan_yang_ditujukan_padanya(): void
    {
        $peserta = User::factory()->create(['role' => Role::Staf]);
        $undangan = Undangan::factory()->create(['nama_acara' => 'Rapat Evaluasi Triwulan']);
        UndanganPeserta::factory()->create([
            'undangan_id' => $undangan->id,
            'user_id' => $peserta->id,
        ]);

        $this->actingAs($peserta)
            ->get(route('kehadiran.index'))
            ->assertOk()
            ->assertSee('Rapat Evaluasi Triwulan');
    }

    // ---------- Konfirmasi kehadiran ----------

    public function test_peserta_bisa_konfirmasi_menghadiri(): void
    {
        $peserta = User::factory()->create();
        $undangan = Undangan::factory()->create();
        $row = UndanganPeserta::factory()->create([
            'undangan_id' => $undangan->id,
            'user_id' => $peserta->id,
        ]);

        $this->actingAs($peserta)
            ->patch(route('kehadiran.konfirmasi', $row), ['status_kehadiran' => 'menghadiri'])
            ->assertRedirect(route('kehadiran.index'));

        $this->assertSame(StatusKehadiran::Menghadiri, $row->fresh()->status_kehadiran);
    }

    public function test_tidak_menghadiri_wajib_sertakan_alasan(): void
    {
        $peserta = User::factory()->create();
        $undangan = Undangan::factory()->create();
        $row = UndanganPeserta::factory()->create([
            'undangan_id' => $undangan->id,
            'user_id' => $peserta->id,
        ]);

        // Tanpa alasan → ditolak, status tidak berubah.
        $this->actingAs($peserta)
            ->patch(route('kehadiran.konfirmasi', $row), ['status_kehadiran' => 'tidak_menghadiri'])
            ->assertSessionHasErrors('alasan_tidak_hadir');
        $this->assertSame(StatusKehadiran::MenungguKonfirmasi, $row->fresh()->status_kehadiran);

        // Dengan alasan → tersimpan.
        $this->actingAs($peserta)
            ->patch(route('kehadiran.konfirmasi', $row), [
                'status_kehadiran' => 'tidak_menghadiri',
                'alasan_tidak_hadir' => 'Ada tugas dinas ke luar kota.',
            ])
            ->assertRedirect(route('kehadiran.index'));

        $row->refresh();
        $this->assertSame(StatusKehadiran::TidakMenghadiri, $row->status_kehadiran);
        $this->assertSame('Ada tugas dinas ke luar kota.', $row->alasan_tidak_hadir);
    }

    public function test_konfirmasi_menghadiri_membersihkan_alasan_sebelumnya(): void
    {
        $peserta = User::factory()->create();
        $undangan = Undangan::factory()->create();
        // Sebelumnya menyatakan tidak hadir + alasan.
        $row = UndanganPeserta::factory()->tidakMenghadiri()->create([
            'undangan_id' => $undangan->id,
            'user_id' => $peserta->id,
        ]);

        $this->actingAs($peserta)
            ->patch(route('kehadiran.konfirmasi', $row), ['status_kehadiran' => 'menghadiri']);

        $row->refresh();
        $this->assertSame(StatusKehadiran::Menghadiri, $row->status_kehadiran);
        $this->assertNull($row->alasan_tidak_hadir);
    }

    public function test_tidak_bisa_konfirmasi_kehadiran_milik_orang_lain(): void
    {
        $peserta = User::factory()->create();
        $orangLain = User::factory()->create();
        $undangan = Undangan::factory()->create();
        $row = UndanganPeserta::factory()->create([
            'undangan_id' => $undangan->id,
            'user_id' => $peserta->id,
        ]);

        $this->actingAs($orangLain)
            ->patch(route('kehadiran.konfirmasi', $row), ['status_kehadiran' => 'menghadiri'])
            ->assertForbidden();

        // Status milik peserta asli tidak berubah.
        $this->assertSame(StatusKehadiran::MenungguKonfirmasi, $row->fresh()->status_kehadiran);
    }

    // ---------- Halaman Pilih Surat untuk Undangan ----------

    public function test_arsiparis_dan_admin_bisa_mengakses_halaman_pilih_surat_undangan(): void
    {
        $arsiparis = $this->arsiparis();

        // Surat 1: Kategori Undangan, belum ada Undangan -> HARUS muncul
        $suratBelumAdaAgenda = SuratMasuk::factory()->create([
            'kategori' => KategoriSurat::Undangan,
            'nomor_surat_asal' => 'UND-001/2026',
            'perihal' => 'Undangan Rapat Koordinasi',
        ]);

        // Surat 2: Kategori Undangan, sudah ada Undangan -> TIDAK boleh muncul
        $suratSudahAdaAgenda = SuratMasuk::factory()->create([
            'kategori' => KategoriSurat::Undangan,
            'nomor_surat_asal' => 'UND-002/2026',
            'perihal' => 'Undangan Sosialisasi',
        ]);
        Undangan::factory()->create(['surat_masuk_id' => $suratSudahAdaAgenda->id]);

        // Surat 3: Kategori Umum -> TIDAK boleh muncul
        $suratUmum = SuratMasuk::factory()->create([
            'kategori' => KategoriSurat::Umum,
            'nomor_surat_asal' => 'UMUM-003/2026',
            'perihal' => 'Surat Biasa',
        ]);

        $response = $this->actingAs($arsiparis)
            ->get(route('undangan.pilih-surat'));

        $response->assertOk()
            ->assertSee('Pilih Surat Masuk Kategori Undangan')
            ->assertSee('UND-001/2026')
            ->assertSee('Undangan Rapat Koordinasi')
            ->assertSee(route('undangan.lengkapi', $suratBelumAdaAgenda->id))
            ->assertSee('Catat Surat Undangan Baru')
            ->assertSee(route('undangan.create-mandiri'))
            ->assertDontSee('UND-002/2026')
            ->assertDontSee('UMUM-003/2026');

        // Admin juga bisa mengakses
        $admin = User::factory()->create(['role' => Role::Admin]);
        $this->actingAs($admin)
            ->get(route('undangan.pilih-surat'))
            ->assertOk()
            ->assertSee('UND-001/2026');
    }

    public function test_non_pengelola_surat_ditolak_akses_halaman_pilih_surat_undangan(): void
    {
        $staf = User::factory()->create(['role' => Role::Staf]);

        $this->actingAs($staf)
            ->get(route('undangan.pilih-surat'))
            ->assertForbidden();

        $kadis = User::factory()->create(['role' => Role::KepalaDinas]);

        $this->actingAs($kadis)
            ->get(route('undangan.pilih-surat'))
            ->assertForbidden();
    }

    public function test_tombol_tambah_undangan_muncul_di_daftar_undangan_arsiparis_dan_admin(): void
    {
        $arsiparis = $this->arsiparis();
        $this->actingAs($arsiparis)
            ->get('/arsiparis/undangan')
            ->assertOk()
            ->assertSee('Tambah Undangan')
            ->assertSee(route('undangan.create-mandiri'));

        $admin = User::factory()->create(['role' => Role::Admin]);
        $this->actingAs($admin)
            ->get('/admin/undangan')
            ->assertOk()
            ->assertSee('Tambah Undangan')
            ->assertSee(route('undangan.create-mandiri'));
    }

    public function test_form_lengkapi_undangan_render_tanpa_error(): void
    {
        $arsiparis = $this->arsiparis();
        $surat = $this->suratUndangan();
        User::factory()->create(['name' => 'Pegawai Undangan']);

        $this->actingAs($arsiparis)
            ->get(route('undangan.lengkapi', $surat))
            ->assertOk()
            ->assertSee('Teruskan ke')
            ->assertDontSee('name="peserta[]"', false);
    }

    public function test_halaman_edit_undangan_memakai_view_undangan_edit(): void
    {
        $arsiparis = $this->arsiparis();
        $undangan = Undangan::factory()->create(['nama_acara' => 'Rapat Evaluasi']);
        $peserta = User::factory()->create(['name' => 'Peserta Terdaftar']);
        UndanganPeserta::factory()->create([
            'undangan_id' => $undangan->id,
            'user_id' => $peserta->id,
        ]);

        $this->actingAs($arsiparis)
            ->get(route('undangan.edit', $undangan))
            ->assertOk()
            ->assertViewIs('undangan.edit')
            ->assertSee('Rapat Evaluasi')
            ->assertSee('Peserta Terdaftar')
            ->assertSee('Simpan Perubahan')
            ->assertSee('bg-blue-700', false)
            ->assertSee('mx-auto max-w-2xl', false);
    }

    public function test_halaman_edit_undangan_legacy_juga_memakai_view_undangan_edit(): void
    {
        $admin = User::factory()->create(['role' => Role::Admin]);
        $undangan = Undangan::factory()->create(['nama_acara' => 'Rapat Legacy']);

        $this->actingAs($admin)
            ->get('/admin/undangan/edit/'.$undangan->id)
            ->assertOk()
            ->assertViewIs('undangan.edit')
            ->assertSee('Rapat Legacy');
    }

    public function test_surat_umum_tidak_bisa_dibuatkan_agenda_lewat_post_langsung(): void
    {
        $surat = SuratMasuk::factory()->create(['kategori' => KategoriSurat::Umum]);
        $this->actingAs(User::factory()->create(['role' => Role::Arsiparis]))
            ->post(route('undangan.lengkapi.store', $surat), $this->agendaPayload())
            ->assertRedirect()->assertSessionHas('error');

        $this->assertDatabaseCount('undangans', 0);
    }

    public function test_route_lama_menyimpan_agenda_pada_surat_yang_dipilih(): void
    {
        foreach ([Role::Admin, Role::Arsiparis] as $role) {
            $surat = SuratMasuk::factory()->create(['kategori' => KategoriSurat::Undangan]);
            $url = $role === Role::Admin ? '/admin/undangan/store' : '/arsiparis/undangan';
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->post($url, $this->agendaPayload() + ['surat_masuk_id' => $surat->id])
                ->assertRedirect()->assertSessionHasNoErrors();

            $this->assertDatabaseHas('undangans', ['surat_masuk_id' => $surat->id]);
        }
    }

    public function test_alias_peserta_user_ids_ditolak_pada_agenda_surat(): void
    {
        $surat = SuratMasuk::factory()->create(['kategori' => KategoriSurat::Undangan]);
        $payload = $this->agendaPayload();
        $payload['peserta_user_ids'] = [User::factory()->create()->id];

        $this->actingAs(User::factory()->create(['role' => Role::Arsiparis]))
            ->post(route('undangan.lengkapi.store', $surat), $payload)
            ->assertSessionHasErrors('peserta_user_ids');
        $this->assertDatabaseMissing('undangans', ['surat_masuk_id' => $surat->id]);
    }

    public function test_pencarian_agenda_memfilter_nama_dan_tempat_serta_memakai_label_wita(): void
    {
        $agenda = Undangan::factory()->create([
            'nama_acara' => 'Rapat-debugging',
            'tempat_acara' => 'Aula-khusus',
            'waktu_mulai' => '09:00:00',
        ]);
        Undangan::factory()->create(['nama_acara' => 'Agenda lain', 'tempat_acara' => 'Ruang biasa']);

        foreach ([Role::Admin, Role::Arsiparis] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            foreach ([['q' => 'Rapat-debugging'], ['cari' => 'Aula-khusus']] as $query) {
                $this->get(route('undangan.index', $query))->assertOk()
                    ->assertViewHas('undangans', fn ($items) => $items->count() === 1 && $items->first()->is($agenda))
                    ->assertSee('09:00 WITA');
            }
            $this->get(route('undangan.index', ['q' => 'tidak-ada-agenda']))
                ->assertViewHas('undangans', fn ($items) => $items->isEmpty());
        }
    }

    public function test_halaman_kehadiran_pengelola_hanya_memuat_undangan_miliknya(): void
    {
        $milikSaya = Undangan::factory()->create(['nama_acara' => 'Agenda milik saya']);
        Undangan::factory()->create(['nama_acara' => 'Agenda milik pegawai lain']);

        foreach ([Role::Admin, Role::Arsiparis] as $role) {
            $user = User::factory()->create(['role' => $role]);
            UndanganPeserta::factory()->create(['undangan_id' => $milikSaya->id, 'user_id' => $user->id]);
            $response = $this->actingAs($user)->get(route('kehadiran.index'))->assertOk()
                ->assertViewIs('kehadiran.index')
                ->assertSee('Agenda milik saya')->assertDontSee('Agenda milik pegawai lain');
            $dom = new DOMDocument;
            @$dom->loadHTML($response->getContent());
            $form = (new DOMXPath($dom))->query('//form[@method="GET"]')->item(0);
            $this->assertSame(route('kehadiran.index'), $form->getAttribute('action'));
            $this->get($form->getAttribute('action').'?cari=Agenda')->assertOk()
                ->assertViewHas('undanganSaya', fn ($items) => $items->count() === 1);
        }
    }

    private function agendaPayload(): array
    {
        return [
            'nama_acara' => 'Agenda uji debugging',
            'tanggal_pelaksanaan' => now()->addDay()->toDateString(),
            'waktu_mulai' => '09:00',
            'tempat_acara' => 'Aula',
            'jenis_pelaksanaan' => 'offline',
            'diteruskan_ke' => User::factory()->create(['role' => Role::KepalaDinas])->id,
        ];
    }
}
