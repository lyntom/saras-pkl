<?php

namespace Tests\Feature;

use App\Enums\KategoriSurat;
use App\Enums\Role;
use App\Enums\SifatSurat;
use App\Enums\StatusDisposisi;
use App\Enums\StatusKehadiran;
use App\Enums\StatusSurat;
use App\Jobs\KirimNotifikasiWa;
use App\Models\Disposisi;
use App\Models\Instruksi;
use App\Models\SuratMasuk;
use App\Models\Undangan;
use App\Models\User;
use App\Models\WaLog;
use Closure;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AlurDisposisiBaruTest extends TestCase
{
    use RefreshDatabase;

    public function test_alur_lengkap_surat_rahasia_dari_arsiparis_sampai_dua_laporan_selesai(): void
    {
        Storage::fake('public');
        $arsiparis = User::factory()->create(['role' => Role::Arsiparis]);
        $kadis = User::factory()->create(['role' => Role::KepalaDinas, 'status_jabatan' => 'plh', 'no_whatsapp' => '08123456789']);
        $sekre = User::factory()->create(['role' => Role::Sekretaris, 'status_jabatan' => 'plt', 'no_whatsapp' => '08123456789']);
        $kabid = User::factory()->create(['role' => Role::KepalaBidang, 'status_jabatan' => 'plh', 'no_whatsapp' => '08123456789']);
        $kasubbag = User::factory()->create(['role' => Role::KepalaSubBagian, 'no_whatsapp' => '08123456789']);
        $staf = User::factory()->create(['role' => Role::Staf, 'no_whatsapp' => '08123456789']);
        $jafung = User::factory()->create(['role' => Role::Jafung, 'no_whatsapp' => '08123456789']);
        $instruksi = Instruksi::factory()->create();

        $this->actingAs($arsiparis)->post('/arsiparis/surat-masuk/store', [
            'nomor_surat_asal' => '005/ALUR/2026', 'tanggal_surat' => '2026-11-25', 'tanggal_diterima' => '2026-11-25',
            'asal_instansi' => 'Instansi Uji', 'perihal' => 'Kajian teknis alur lengkap', 'diteruskan_ke' => $kadis->id,
            'file_scan' => UploadedFile::fake()->create('surat.pdf', 10, 'application/pdf'),
        ])->assertRedirect('/arsiparis/surat-masuk')->assertSessionHasNoErrors();
        $surat = SuratMasuk::firstOrFail();

        $this->actingAs($kadis)->post('/plh-kadis/disposisi/store', [
            'surat_masuk_id' => $surat->id, 'sifat_surat' => 'rahasia', 'kepada_user_id' => $sekre->id,
            'instruksi' => [$instruksi->id], 'catatan_arahan' => 'Catatan internal rahasia',
        ])->assertRedirect(route('surat-masuk.disposisi', $surat))->assertSessionHasNoErrors();
        $akar = $surat->disposisiAwal()->firstOrFail();
        $this->actingAs($sekre)->get('/plt-sekre/disposisi/teruskan/'.$akar->id)->assertOk();
        foreach ([$kabid, $kasubbag] as $penerima) {
            $this->post(route('disposisi.teruskan.store', $akar), [
                'kepada_user_id' => $penerima->id, 'instruksi' => [$instruksi->id],
            ])->assertRedirect()->assertSessionHasNoErrors();
        }

        foreach ([[$kabid, $staf], [$kasubbag, $jafung]] as [$atasan, $pelaksana]) {
            $node = $surat->disposisis()->where('kepada_user_id', $atasan->id)->firstOrFail();
            $this->actingAs($atasan)->post(route('disposisi.teruskan.store', $node), [
                'kepada_user_id' => $pelaksana->id, 'instruksi' => [$instruksi->id],
            ])->assertRedirect()->assertSessionHasNoErrors();
        }
        $this->assertDatabaseCount('disposisis', 5);
        $logs = WaLog::where('jenis_notifikasi', 'disposisi_baru')->get();
        $this->assertCount(5, $logs);
        foreach ($logs as $log) {
            $this->assertStringNotContainsString('Kajian teknis alur lengkap', $log->isi_pesan);
            $this->assertStringNotContainsString('Catatan internal rahasia', $log->isi_pesan);
        }

        $nodeStaf = $surat->disposisis()->where('kepada_user_id', $staf->id)->firstOrFail();
        $nodeJafung = $surat->disposisis()->where('kepada_user_id', $jafung->id)->firstOrFail();
        $this->actingAs($jafung)->post(route('laporan.store', $nodeStaf), ['uraian_hasil' => 'Laporan milik orang lain'])->assertForbidden();
        $this->actingAs($staf)->post('/staf/laporan/store', [
            'disposisi_id' => $nodeStaf->id, 'uraian_hasil' => 'Cabang staf selesai',
            'lampiran' => [UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf')],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(StatusSurat::Proses, $surat->fresh()->status);
        $this->actingAs($jafung)->post(route('laporan.store', $nodeJafung), ['uraian_hasil' => 'Cabang jafung selesai'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(StatusSurat::Selesai, $surat->fresh()->status);
        $this->assertDatabaseCount('laporan_disposisis', 2);
        $this->post(route('laporan.store', $nodeJafung), ['uraian_hasil' => 'Laporan ganda'])->assertForbidden();
        $this->assertDatabaseCount('laporan_disposisis', 2);

        $file = $nodeStaf->laporan()->firstOrFail()->files()->firstOrFail();
        $this->actingAs($kadis)->get(route('surat-masuk.disposisi', $surat))->assertOk()
            ->assertSee('Cabang staf selesai')->assertSee('Cabang jafung selesai');
        $this->get(route('dokumen.laporan-file', $file))->assertOk();
        $asing = User::factory()->create(['role' => Role::Staf]);
        $this->actingAs($asing)->get(route('dokumen.surat-masuk', $surat))->assertForbidden();
        $this->get(route('dokumen.laporan-file', $file))->assertForbidden();
        $this->get(route('disposisi.cetak', $nodeStaf))->assertForbidden();
    }

    public function test_alur_undangan_mandiri_sinkron_peserta_konfirmasi_dan_penguncian_waktu(): void
    {
        $arsiparis = User::factory()->create(['role' => Role::Arsiparis]);
        $kadis = User::factory()->create(['role' => Role::KepalaDinas]);
        $staf = User::factory()->create(['role' => Role::Staf]);
        $jafung = User::factory()->create(['role' => Role::Jafung]);
        $kabid = User::factory()->create(['role' => Role::KepalaBidang]);
        $payload = [
            'nama_acara' => 'Agenda alur lengkap', 'tanggal_pelaksanaan' => now()->addDays(2)->toDateString(),
            'waktu_mulai' => '09:00', 'tempat_acara' => 'Aula', 'jenis_pelaksanaan' => 'offline',
            'diteruskan_ke' => $kadis->id,
        ];
        $this->actingAs($arsiparis)->post(route('undangan.store-mandiri'), $payload)->assertRedirect()->assertSessionHasNoErrors();
        $undangan = Undangan::firstOrFail();
        $this->assertNull($undangan->surat_masuk_id);
        $this->assertSame($kadis->id, (int) $undangan->diteruskan_ke);
        $this->assertDatabaseCount('surat_masuks', 0);
        $pesertaKadis = $undangan->pesertas()->where('user_id', $kadis->id)->firstOrFail();
        $this->actingAs($kadis)->patch(route('kehadiran.konfirmasi', $pesertaKadis), ['status_kehadiran' => 'menghadiri'])->assertRedirect();
        $this->patch(route('undangan.peserta.update', $undangan), ['peserta' => [$kadis->id, $staf->id, $jafung->id]])
            ->assertRedirect()->assertSessionHasNoErrors();
        $pesertaStaf = $undangan->pesertas()->where('user_id', $staf->id)->firstOrFail();
        $this->actingAs($kabid)->patch(route('kehadiran.konfirmasi', $pesertaStaf), ['status_kehadiran' => 'menghadiri'])->assertForbidden();
        $this->actingAs($staf)->patch(route('kehadiran.konfirmasi', $pesertaStaf), ['status_kehadiran' => 'menghadiri'])->assertRedirect();
        unset($payload['diteruskan_ke']);
        $payload['nama_acara'] = 'Agenda alur lengkap diperbarui';
        $this->actingAs($arsiparis)->put('/arsiparis/undangan/update/'.$undangan->id, $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('undangan_pesertas', ['undangan_id' => $undangan->id, 'user_id' => $jafung->id]);
        $this->actingAs($kadis)->patch(route('undangan.peserta.update', $undangan), ['peserta' => [$kadis->id, $staf->id, $kabid->id]])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(StatusKehadiran::Menghadiri, $pesertaStaf->fresh()->status_kehadiran);
        $this->assertDatabaseMissing('undangan_pesertas', ['undangan_id' => $undangan->id, 'user_id' => $jafung->id]);
        $pesertaKabid = $undangan->pesertas()->where('user_id', $kabid->id)->firstOrFail();
        Queue::fake();
        $this->actingAs($arsiparis)->post(route('undangan.reminder-kehadiran', $undangan))->assertRedirect();
        Queue::assertPushed(KirimNotifikasiWa::class, 1);

        $this->travelTo($undangan->mulaiPada()->addMinute());
        $this->actingAs($kabid)->patch(route('kehadiran.konfirmasi', $pesertaKabid), ['status_kehadiran' => 'menghadiri'])->assertForbidden();
        $this->assertSame(StatusKehadiran::MenungguKonfirmasi, $pesertaKabid->fresh()->status_kehadiran);
        $this->travelBack();
    }

    public function test_disposisi_awal_mengecek_ulang_state_setelah_validasi(): void
    {
        Queue::fake();
        $kadis = User::factory()->create(['role' => Role::KepalaDinas]);
        $sekre = User::factory()->create(['role' => Role::Sekretaris]);
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);
        $instruksi = Instruksi::factory()->create();
        $this->ubahSebelumTransaksi(function () use ($surat, $kadis, $sekre) {
            Disposisi::factory()->create(['surat_masuk_id' => $surat->id, 'dari_user_id' => $kadis->id, 'kepada_user_id' => $sekre->id]);
            $surat->update(['sifat_surat' => SifatSurat::Biasa, 'status' => StatusSurat::Proses]);
        });

        $this->actingAs($kadis)->post(route('disposisi.store', $surat), [
            'sifat_surat' => 'rahasia', 'kepada_user_id' => $sekre->id, 'instruksi' => [$instruksi->id],
        ])->assertForbidden();
        $this->assertDatabaseCount('disposisis', 1);
        $this->assertSame(SifatSurat::Biasa, $surat->fresh()->sifat_surat);
    }

    public function test_penerusan_mengecek_ulang_duplikasi_setelah_validasi(): void
    {
        Queue::fake();
        $sekre = User::factory()->create(['role' => Role::Sekretaris]);
        $kabid = User::factory()->create(['role' => Role::KepalaBidang]);
        $akar = Disposisi::factory()->create(['kepada_user_id' => $sekre->id]);
        $instruksi = Instruksi::factory()->create();
        $this->ubahSebelumTransaksi(function () use ($akar, $sekre, $kabid) {
            $akar->children()->create([
                'surat_masuk_id' => $akar->surat_masuk_id, 'dari_user_id' => $sekre->id,
                'kepada_user_id' => $kabid->id, 'status' => StatusDisposisi::Diteruskan, 'tanggal_disposisi' => now(),
            ]);
            $akar->update(['status' => StatusDisposisi::Ditindaklanjuti]);
        });

        $this->actingAs($sekre)->post(route('disposisi.teruskan.store', $akar), [
            'kepada_user_id' => $kabid->id, 'instruksi' => [$instruksi->id],
        ])->assertSessionHasErrors('kepada_user_id');
        $this->assertCount(1, $akar->children()->get());
    }

    public function test_laporan_ditolak_jika_node_sudah_diteruskan_setelah_validasi(): void
    {
        Storage::fake('public');
        $sekre = User::factory()->create(['role' => Role::Sekretaris]);
        $kabid = User::factory()->create(['role' => Role::KepalaBidang]);
        $akar = Disposisi::factory()->create(['kepada_user_id' => $sekre->id]);
        $this->ubahSebelumTransaksi(function () use ($akar, $sekre, $kabid) {
            $akar->children()->create([
                'surat_masuk_id' => $akar->surat_masuk_id, 'dari_user_id' => $sekre->id,
                'kepada_user_id' => $kabid->id, 'status' => StatusDisposisi::Diteruskan, 'tanggal_disposisi' => now(),
            ]);
            $akar->update(['status' => StatusDisposisi::Ditindaklanjuti]);
        });

        $this->actingAs($sekre)->post(route('laporan.store', $akar), [
            'uraian_hasil' => 'Tidak boleh melaporkan node yang sudah diteruskan.',
            'lampiran' => [UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf')],
        ])->assertForbidden();
        $this->assertDatabaseCount('laporan_disposisis', 0);
        $this->assertCount(0, Storage::disk('public')->allFiles('laporan-disposisi'));
    }

    public static function jejakSuratProvider(): array
    {
        return ['disposisi' => [true], 'undangan' => [false]];
    }

    #[DataProvider('jejakSuratProvider')]
    public function test_penghapusan_surat_mempertahankan_riwayat_yang_baru_dibuat(bool $disposisi): void
    {
        $disk = Storage::fake('public');
        $surat = SuratMasuk::factory()->create(['file_scan' => 'surat-masuk/arsip.pdf']);
        $disk->put($surat->file_scan, 'Dokumen arsip');
        $this->ubahSebelumTransaksi(function () use ($surat, $disposisi) {
            $factory = $disposisi ? Disposisi::factory() : Undangan::factory();
            $factory->create(['surat_masuk_id' => $surat->id]);
        });

        $this->actingAs(User::factory()->create(['role' => Role::Arsiparis]))
            ->delete(route('surat-masuk.destroy', $surat))->assertSessionHas('error');

        $this->assertNotNull($surat->fresh());
        $this->assertDatabaseCount($disposisi ? 'disposisis' : 'undangans', 1);
        $disk->assertExists('surat-masuk/arsip.pdf');
    }

    public static function konflikAgendaProvider(): array
    {
        return ['agenda sudah dibuat' => [true], 'kategori surat diubah' => [false]];
    }

    #[DataProvider('konflikAgendaProvider')]
    public function test_agenda_mengecek_ulang_surat_dan_duplikasi_sebelum_disimpan(bool $agendaSudahAda): void
    {
        $surat = SuratMasuk::factory()->create(['kategori' => KategoriSurat::Undangan]);
        $kadis = User::factory()->create(['role' => Role::KepalaDinas]);
        $this->ubahSebelumTransaksi(function () use ($surat, $agendaSudahAda) {
            if ($agendaSudahAda) {
                Undangan::factory()->create(['surat_masuk_id' => $surat->id, 'nama_acara' => 'Agenda pertama']);
            } else {
                $surat->update(['kategori' => KategoriSurat::Umum]);
            }
        });

        $this->actingAs(User::factory()->create(['role' => Role::Arsiparis]))
            ->post(route('undangan.lengkapi.store', $surat), [
                'nama_acara' => 'Agenda kedua', 'tanggal_pelaksanaan' => now()->addDay()->toDateString(),
                'waktu_mulai' => '09:00', 'tempat_acara' => 'Aula', 'jenis_pelaksanaan' => 'offline',
                'diteruskan_ke' => $kadis->id,
            ])->assertSessionHasErrors('nama_acara');

        $this->assertDatabaseCount('undangans', $agendaSudahAda ? 1 : 0);
        $this->assertDatabaseCount('undangan_pesertas', 0);
    }

    /** Simulasikan operasi lain yang selesai antara validasi dan awal transaksi. */
    private function ubahSebelumTransaksi(Closure $ubah): void
    {
        $manager = DB::getFacadeRoot();
        $connection = $manager->connection();
        $proxy = Mockery::mock($manager);
        $proxy->shouldReceive('transaction')->once()->andReturnUsing(function ($callback, $attempts = 1) use ($connection, $ubah) {
            $ubah();

            return $connection->transaction($callback, $attempts);
        });
        DB::swap($proxy);
    }

    // Ekspektasi dari alur yang diminta, terpisah dari implementasi enum.
    private const TUJUAN = [
        'kepala_dinas' => ['sekretaris'],
        'sekretaris' => ['kepala_bidang', 'kepala_sub_bagian'],
        'kepala_bidang' => ['jafung', 'staf'],
        'kepala_sub_bagian' => ['jafung', 'staf'],
    ];

    public static function roleProvider(): array
    {
        $cases = [];
        foreach (Role::cases() as $role) {
            foreach ($role->mendukungStatusJabatan() ? ['definitif', 'plt', 'plh'] : ['definitif'] as $status) {
                $cases[$role->value.'-'.$status] = [$role, $status];
            }
        }

        return $cases;
    }

    public static function penerusanProvider(): array
    {
        $cases = [];
        foreach (self::TUJUAN as $pengirim => $tujuan) {
            foreach (['definitif', 'plt', 'plh'] as $statusPengirim) {
                foreach (Role::cases() as $penerima) {
                    $valid = in_array($penerima->value, $tujuan, true);
                    $variants = $valid && $penerima->mendukungStatusJabatan() ? ['definitif', 'plt', 'plh'] : ['definitif'];
                    foreach ($variants as $statusPenerima) {
                        $cases[$pengirim.'-'.$statusPengirim.'-'.$penerima->value.'-'.$statusPenerima] = [Role::from($pengirim), $statusPengirim, $penerima, $statusPenerima, $valid];
                    }
                }
            }
        }

        return $cases;
    }

    #[DataProvider('penerusanProvider')]
    public function test_setiap_jenjang_dan_penerusan_yang_melompat(Role $role, string $status, Role $roleTujuan, string $statusTujuan, bool $valid): void
    {
        Queue::fake();
        $pengirim = User::factory()->create(['role' => $role, 'status_jabatan' => $status]);
        $penerima = User::factory()->create(['role' => $roleTujuan, 'status_jabatan' => $statusTujuan]);
        $data = ['kepada_user_id' => $penerima->id, 'instruksi' => [Instruksi::factory()->create()->id]];
        $this->assertSame($valid, User::query()->bawahanDisposisi($pengirim)->whereKey($penerima)->exists());
        $this->actingAs($pengirim);
        if ($role === Role::KepalaDinas) {
            $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $pengirim->id]);
            $response = $this->post(route('disposisi.store', $surat), $data + ['sifat_surat' => 'biasa']);
        } else {
            $node = Disposisi::factory()->create(['kepada_user_id' => $pengirim->id]);
            $this->get(route('disposisi.teruskan.create', $node))->assertOk()
                ->assertViewHas('tujuanOptions', fn ($users) => $users->contains($penerima) === $valid);
            $response = $this->post(route('disposisi.teruskan.store', $node), $data);
        }
        if ($valid) {
            $response->assertSessionHasNoErrors()->assertRedirect();
            $this->assertDatabaseHas('disposisis', ['dari_user_id' => $pengirim->id, 'kepada_user_id' => $penerima->id]);
        } else {
            $response->assertSessionHasErrors('kepada_user_id');
            $this->assertDatabaseMissing('disposisis', ['dari_user_id' => $pengirim->id, 'kepada_user_id' => $penerima->id]);
        }
    }

    public function test_sekretaris_mendapat_enam_pilihan_kabid_dan_kasubbag(): void
    {
        $this->seed(DatabaseSeeder::class);
        $sekretaris = User::where('username', 'sekre')->firstOrFail();
        $node = Disposisi::factory()->create(['kepada_user_id' => $sekretaris->id]);
        $this->actingAs($sekretaris)->get(route('disposisi.teruskan.create', $node))->assertOk()
            ->assertViewHas('tujuanOptions', function ($users) {
                $this->assertCount(6, $users);
                foreach ([Role::KepalaBidang, Role::KepalaSubBagian] as $role) {
                    $this->assertSame(['definitif', 'plh', 'plt'], $users->where('role', $role)->pluck('status_jabatan')->sort()->values()->all());
                }

                return true;
            });
    }

    public static function laporanProvider(): array
    {
        $cases = [];
        foreach (self::roleProvider() as $name => [$role, $status]) {
            foreach ([false, true] as $wajib) {
                $cases[$name.'-'.(int) $wajib] = [$role, $status, $wajib];
            }
        }

        return $cases;
    }

    #[DataProvider('laporanProvider')]
    public function test_akses_laporan_dan_tombol_di_semua_role(Role $role, string $status, bool $wajib): void
    {
        $penerima = User::factory()->create(['role' => $role, 'status_jabatan' => $status]);
        $node = Disposisi::factory()->create(['kepada_user_id' => $penerima->id, 'wajib_dihadiri' => $wajib]);
        $boleh = in_array($role, [Role::Sekretaris, Role::Jafung, Role::Staf], true);
        $this->assertSame($boleh, $penerima->can('lapor', $node));
        $this->actingAs($penerima);
        $halaman = [route('surat-masuk.disposisi', $node->surat_masuk_id)];
        if (! in_array($role, [Role::Admin, Role::Arsiparis, Role::KepalaDinas], true)) {
            $halaman[] = route('disposisi.index');
        }
        foreach ($halaman as $url) {
            $page = $this->get($url)->assertOk();
            if ($boleh) {
                $page->assertSee(route('laporan.create', $node), false);
            } else {
                $page->assertDontSee(route('laporan.create', $node), false);
            }
        }
        $this->get(route('laporan.create', $node))->assertStatus($boleh ? 200 : 403);
        $response = $this->post(route('laporan.store', $node), ['uraian_hasil' => 'Laporan pelaksanaan']);
        if ($boleh) {
            $response->assertSessionHasNoErrors()->assertRedirect();
            $this->assertDatabaseHas('laporan_disposisis', ['disposisi_id' => $node->id]);
        } else {
            $response->assertForbidden();
            $this->assertDatabaseMissing('laporan_disposisis', ['disposisi_id' => $node->id]);
        }
    }

    #[DataProvider('roleProvider')]
    public function test_wajib_dihadiri_hanya_menghalangi_penerusan_sekretaris(Role $role, string $status): void
    {
        $penerima = User::factory()->create(['role' => $role, 'status_jabatan' => $status]);
        $node = Disposisi::factory()->create(['kepada_user_id' => $penerima->id, 'wajib_dihadiri' => true]);
        $boleh = in_array($role, [Role::KepalaBidang, Role::KepalaSubBagian], true);
        $this->assertSame($boleh, $penerima->can('teruskan', $node));
        $this->actingAs($penerima)->get(route('disposisi.teruskan.create', $node))->assertStatus($boleh ? 200 : 403);
        $response = $this->post(route('disposisi.teruskan.store', $node), [
            'kepada_user_id' => User::factory()->create(['role' => Role::Staf])->id,
            'instruksi' => [Instruksi::factory()->create()->id],
        ]);
        if ($boleh) {
            $response->assertSessionHasNoErrors()->assertRedirect();
        } else {
            $response->assertForbidden();
        }
        $halaman = [route('surat-masuk.disposisi', $node->surat_masuk_id)];
        if (! in_array($role, [Role::Admin, Role::Arsiparis], true)) {
            $halaman[] = route('disposisi.index');
        }
        foreach ($halaman as $url) {
            $page = $this->get($url)->assertOk();
            if ($boleh) {
                $page->assertSee(route('disposisi.teruskan.create', $node), false);
            } else {
                $page->assertDontSee(route('disposisi.teruskan.create', $node), false);
            }
        }
        $this->assertDatabaseCount('disposisis', $boleh ? 2 : 1);
    }

    public function test_node_wajib_dihadiri_dengan_anak_lama_tetap_bisa_dilaporkan(): void
    {
        $sekretaris = User::factory()->create(['role' => Role::Sekretaris]);
        $node = Disposisi::factory()->create(['kepada_user_id' => $sekretaris->id, 'wajib_dihadiri' => true]);
        $anak = Disposisi::factory()->create(['parent_id' => $node->id, 'surat_masuk_id' => $node->surat_masuk_id]);
        $this->assertTrue($sekretaris->can('lapor', $node));
        $this->assertFalse($sekretaris->can('teruskan', $node));
        $this->actingAs($sekretaris)->get(route('laporan.create', $node))->assertOk();
        $this->get('/sekre/laporan/buat')->assertOk();
        $this->post('/sekre/laporan/store', ['uraian_hasil' => 'Sudah hadir'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('laporan_disposisis', ['disposisi_id' => $node->id]);
        $this->assertNull($anak->fresh()->laporan);
    }
}
