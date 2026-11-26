<?php

namespace Tests\Feature;

use App\Enums\KategoriSurat;
use App\Enums\Role;
use App\Enums\SifatSurat;
use App\Jobs\KirimNotifikasiWa;
use App\Models\Disposisi;
use App\Models\SuratMasuk;
use App\Models\Undangan;
use App\Models\UndanganPeserta;
use App\Models\User;
use App\Models\WaLog;
use App\Services\Wa\WaGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Queue;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class AlurUndanganBaruTest extends TestCase
{
    use RefreshDatabase;

    public static function pembuatanProvider(): array
    {
        $cases = [];
        foreach ([Role::Arsiparis, Role::Admin] as $role) {
            foreach (['definitif', 'plt', 'plh'] as $status) {
                foreach (['mandiri', 'surat'] as $alur) {
                    $cases[$role->value.' '.$status.' '.$alur] = [$role, $status, $alur];
                }
            }
        }

        return $cases;
    }

    #[DataProvider('pembuatanProvider')]
    public function test_pembuatan_meneruskan_ke_kadis_dengan_satu_peserta_dan_satu_wa(Role $role, string $status, string $alur): void
    {
        $kadis = $this->kadis(['status_jabatan' => $status]);
        $this->actingAs(User::factory()->create(['role' => $role]));
        $this->post($this->storeUrl($alur), $this->payload($kadis))
            ->assertRedirect()->assertSessionHasNoErrors();

        $undangan = Undangan::sole();
        $this->assertSame($kadis->id, (int) $undangan->diteruskan_ke);
        $this->assertDatabaseCount('undangan_pesertas', 1);
        $this->assertDatabaseHas('undangan_pesertas', [
            'undangan_id' => $undangan->id, 'user_id' => $kadis->id, 'status_kehadiran' => 'menunggu_konfirmasi',
        ]);
        $this->assertDatabaseCount('wa_logs', 1);
        $this->assertDatabaseHas('wa_logs', [
            'user_id' => $kadis->id, 'jenis_notifikasi' => 'undangan_baru', 'status_kirim' => 'berhasil',
        ]);
        $this->actingAs($kadis)->get(route('kehadiran.index'))->assertOk()->assertSee('Rapat alur baru');
    }

    public function test_tujuan_wajib_kadis_aktif_di_kedua_alur(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Arsiparis]));
        $kadis = $this->kadis();
        $nonaktif = $this->kadis(['status' => 'nonaktif']);
        foreach (['mandiri', 'surat'] as $alur) {
            $url = $this->storeUrl($alur);
            $payload = $this->payload($kadis);
            unset($payload['diteruskan_ke']);
            $this->post($url, $payload)->assertSessionHasErrors('diteruskan_ke');
            foreach ([null, '', 999999, [$kadis->id], $nonaktif->id, ...collect(Role::cases())
                ->reject(fn ($role) => $role === Role::KepalaDinas)
                ->map(fn ($role) => User::factory()->create(['role' => $role])->id)->all()] as $tujuan) {
                $this->post($url, [...$this->payload($kadis), 'diteruskan_ke' => $tujuan])
                    ->assertSessionHasErrors('diteruskan_ke');
            }
        }
        $this->assertDatabaseCount('undangans', 0);
        $this->assertDatabaseCount('wa_logs', 0);
    }

    public function test_pengelola_surat_dilarang_mengirim_input_peserta_termasuk_alias_dan_input_kosong(): void
    {
        $kadis = $this->kadis();
        foreach ([Role::Arsiparis, Role::Admin] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            foreach (['mandiri', 'surat'] as $alur) {
                $url = $this->storeUrl($alur);
                foreach (['peserta', 'peserta_user_ids'] as $field) {
                    foreach ([[$kadis->id], [], null] as $peserta) {
                        $this->post($url, $this->payload($kadis) + [$field => $peserta])
                            ->assertSessionHasErrors($field);
                    }
                }
            }
        }
        $this->assertDatabaseCount('undangans', 0);
        $this->assertDatabaseCount('undangan_pesertas', 0);
        $this->assertDatabaseCount('wa_logs', 0);
    }

    public function test_form_tunggal_hanya_menampilkan_kadis_aktif(): void
    {
        $kadis = $this->kadis(['name' => 'Kadis Aktif']);
        $this->kadis(['name' => 'Plt Aktif', 'status_jabatan' => 'plt']);
        $this->kadis(['name' => 'Plh Aktif', 'status_jabatan' => 'plh']);
        $this->kadis(['name' => 'Kadis Nonaktif', 'status' => 'nonaktif']);
        User::factory()->create(['name' => 'Pegawai Bukan Kadis']);
        $surat = SuratMasuk::factory()->create(['kategori' => KategoriSurat::Undangan]);
        foreach ([Role::Arsiparis, Role::Admin] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            foreach ([route('undangan.create-mandiri'), route('undangan.lengkapi', $surat), '/'.$role->value.'/undangan/tambah/'.$surat->id] as $url) {
                $this->get($url)->assertOk()->assertSee('Teruskan ke')
                    ->assertSee('name="diteruskan_ke"', false)->assertDontSee('name="peserta[]"', false)
                    ->assertSee($kadis->name)->assertSee('Plt Aktif')->assertSee('Plh Aktif')
                    ->assertDontSee('Kadis Nonaktif')->assertDontSee('Pegawai Bukan Kadis');
            }
        }
    }

    private function kadis(array $attributes = []): User
    {
        return User::factory()->create(['role' => Role::KepalaDinas, 'no_whatsapp' => '08123456789', ...$attributes]);
    }

    public function test_kadis_tujuan_melihat_kotak_masuk_dan_mengelola_peserta_di_semua_varian(): void
    {
        foreach (['definitif', 'plt', 'plh'] as $status) {
            $kadis = $this->kadis(['status_jabatan' => $status]);
            $undangan = Undangan::factory()->create(['diteruskan_ke' => $kadis->id, 'nama_acara' => 'Undangan untuk '.$status]);
            UndanganPeserta::factory()->create(['undangan_id' => $undangan->id, 'user_id' => $kadis->id]);
            Undangan::factory()->create(['nama_acara' => 'Undangan lama tanpa tujuan']);
            $pegawai = User::factory()->create(['name' => 'Pegawai aktif', 'no_whatsapp' => '08123456788']);
            User::factory()->create(['name' => 'Pegawai nonaktif', 'status' => 'nonaktif']);
            User::factory()->create(['name' => 'Admin bukan peserta', 'role' => Role::Admin]);
            $this->actingAs($kadis);
            foreach ([route('undangan.masuk'), '/'.$kadis->viewPrefix().'/undangan-masuk'] as $url) {
                $this->get($url)->assertOk()->assertViewIs($kadis->viewPrefix().'.undangan-masuk')
                    ->assertSee('Undangan untuk '.$status)->assertSee('Kelola Peserta')
                    ->assertDontSee('Undangan lama tanpa tujuan')
                    ->assertViewHas('undangans', fn ($items) => $items->count() === 1 && $items->first()->is($undangan));
            }
            foreach ([route('undangan.peserta.edit', $undangan), '/'.$kadis->viewPrefix().'/undangan/'.$undangan->id.'/peserta'] as $url) {
                $this->get($url)->assertOk()->assertViewIs($kadis->viewPrefix().'.undangan-kelola-peserta')
                    ->assertSee('Pegawai aktif')->assertDontSee('Pegawai nonaktif')->assertDontSee('Admin bukan peserta');
            }
            $this->patch(route('undangan.peserta.update', $undangan), ['peserta' => [$kadis->id, $pegawai->id]])
                ->assertSessionHasNoErrors()->assertRedirect();
            $this->assertDatabaseHas('undangan_pesertas', [
                'undangan_id' => $undangan->id, 'user_id' => $pegawai->id, 'status_kehadiran' => 'menunggu_konfirmasi',
            ]);
        }
    }

    public function test_kadis_lain_dan_semua_role_lain_mendapat_403_meski_sudah_menjadi_peserta(): void
    {
        $kadis = $this->kadis();
        $undangan = Undangan::factory()->create(['diteruskan_ke' => $kadis->id]);
        foreach (Role::cases() as $role) {
            $user = User::factory()->create(['role' => $role]);
            UndanganPeserta::factory()->create(['undangan_id' => $undangan->id, 'user_id' => $user->id]);
            $this->actingAs($user);
            foreach (['', '/kadis', '/plt-kadis', '/plh-kadis'] as $prefix) {
                $url = $prefix.'/undangan/'.$undangan->id.'/peserta';
                $this->get($url)->assertForbidden();
                $this->patch($url, ['peserta' => [$user->id]])->assertForbidden();
                if ($role !== Role::KepalaDinas) {
                    $this->get($prefix.'/undangan-masuk')->assertForbidden();
                }
            }
        }
        $this->assertDatabaseCount('wa_logs', 0);
    }

    public function test_kadis_dapat_menambah_banyak_peserta_dan_mencabut_yang_belum_konfirmasi_tanpa_wa_ganda(): void
    {
        $kadis = $this->kadis();
        $this->actingAs(User::factory()->create(['role' => Role::Arsiparis]))
            ->post(route('undangan.store-mandiri'), $this->payload($kadis))->assertSessionHasNoErrors();
        $undangan = Undangan::sole();
        $pegawai = User::factory()->count(2)->create(['no_whatsapp' => '08123456788']);
        $ids = [$kadis->id, ...$pegawai->pluck('id')->all()];
        $this->actingAs($kadis);
        foreach ([route('undangan.peserta.update', $undangan), '/kadis/undangan/'.$undangan->id.'/peserta'] as $url) {
            $this->patch($url, ['peserta' => $ids])->assertSessionHasNoErrors()->assertRedirect();
        }
        $this->assertDatabaseCount('undangan_pesertas', 3);
        $this->assertDatabaseCount('wa_logs', 3);
        foreach ($ids as $userId) {
            $this->assertSame(1, WaLog::where('user_id', $userId)->where('jenis_notifikasi', 'undangan_baru')->count());
        }
        $this->patch(route('undangan.peserta.update', $undangan), ['peserta' => [$kadis->id, $pegawai[0]->id]])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseMissing('undangan_pesertas', ['undangan_id' => $undangan->id, 'user_id' => $pegawai[1]->id]);
        $this->assertDatabaseCount('wa_logs', 3);
    }

    public function test_peserta_yang_sudah_konfirmasi_tidak_boleh_dicabut_dan_perubahan_gagal_atomik(): void
    {
        $kadis = $this->kadis();
        $this->actingAs($kadis);
        foreach (['menghadiri', 'tidak_menghadiri'] as $status) {
            $undangan = Undangan::factory()->create(['diteruskan_ke' => $kadis->id]);
            $row = UndanganPeserta::factory()->create(['undangan_id' => $undangan->id, 'status_kehadiran' => $status]);
            $baru = User::factory()->create(['no_whatsapp' => '08123456788']);
            $this->patch(route('undangan.peserta.update', $undangan), ['peserta' => [$baru->id]])
                ->assertSessionHasErrors('peserta');
            $this->assertDatabaseHas('undangan_pesertas', ['id' => $row->id, 'status_kehadiran' => $status]);
            $this->assertDatabaseMissing('undangan_pesertas', ['undangan_id' => $undangan->id, 'user_id' => $baru->id]);
            $this->get(route('undangan.peserta.edit', $undangan))->assertOk()
                ->assertSee('name="peserta[]" value="'.$row->user_id.'"', false);
        }
        $this->assertDatabaseCount('wa_logs', 0);
    }

    public function test_peserta_baru_wajib_pegawai_aktif_dan_bukan_admin_arsiparis(): void
    {
        $kadis = $this->kadis();
        $undangan = Undangan::factory()->create(['diteruskan_ke' => $kadis->id]);
        $this->actingAs($kadis);
        $nonaktif = User::factory()->create(['status' => 'nonaktif']);
        $admin = User::factory()->create(['role' => Role::Admin]);
        $arsiparis = User::factory()->create(['role' => Role::Arsiparis]);
        foreach ([$nonaktif, $admin, $arsiparis] as $user) {
            $this->patch(route('undangan.peserta.update', $undangan), ['peserta' => [$user->id]])
                ->assertSessionHasErrors('peserta');
        }
        $this->assertDatabaseCount('undangan_pesertas', 0);
        $this->assertDatabaseCount('wa_logs', 0);
    }

    public function test_kadis_bisa_konfirmasi_hadir_dan_tidak_hadir_tanpa_wa_tambahan(): void
    {
        $kadis = $this->kadis();
        $this->actingAs(User::factory()->create(['role' => Role::Admin]))
            ->post(route('undangan.store-mandiri'), $this->payload($kadis))->assertSessionHasNoErrors();
        $row = Undangan::sole()->pesertas()->sole();
        $this->actingAs($kadis)->patch(route('kehadiran.konfirmasi', $row), ['status_kehadiran' => 'menghadiri'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('undangan_pesertas', ['id' => $row->id, 'status_kehadiran' => 'menghadiri']);
        $this->patch(route('kehadiran.konfirmasi', $row), ['status_kehadiran' => 'tidak_menghadiri', 'alasan_tidak_hadir' => 'Tugas luar'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('undangan_pesertas', ['id' => $row->id, 'status_kehadiran' => 'tidak_menghadiri', 'alasan_tidak_hadir' => 'Tugas luar']);
        $this->assertDatabaseCount('wa_logs', 1);
    }

    public function test_edit_pengelola_hanya_mengubah_agenda_dan_menampilkan_peserta_readonly(): void
    {
        $kadis = $this->kadis();
        foreach ([Role::Arsiparis, Role::Admin] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            foreach ([null, $kadis->id] as $tujuan) {
                $undangan = Undangan::factory()->create(['diteruskan_ke' => $tujuan]);
                $peserta = UndanganPeserta::factory()->create([
                    'undangan_id' => $undangan->id, 'user_id' => $kadis->id,
                    'status_kehadiran' => 'tidak_menghadiri', 'alasan_tidak_hadir' => 'Ada kegiatan lain',
                ]);
                $sebelum = $peserta->getAttributes();
                foreach ([route('undangan.edit', $undangan), '/'.$role->value.'/undangan/edit/'.$undangan->id] as $url) {
                    $this->get($url)->assertOk()->assertSee($kadis->name)
                        ->assertSee('Tidak Menghadiri')->assertSee('Ada kegiatan lain')
                        ->assertSee(route('undangan.reminder-kehadiran', $undangan))
                        ->assertDontSee('name="peserta', false)->assertDontSee('name="diteruskan_ke"', false);
                }
                $payload = $this->payload($kadis);
                unset($payload['diteruskan_ke']);
                $payload['nama_acara'] = 'Agenda diubah';
                $this->put(route('undangan.update', $undangan), $payload)->assertSessionHasNoErrors()->assertRedirect();
                $this->assertSame('Agenda diubah', $undangan->fresh()->nama_acara);
                $this->assertEquals($sebelum, $peserta->fresh()->getAttributes());
                $this->assertSame($tujuan, $undangan->fresh()->diteruskan_ke);
            }
        }
        $this->assertDatabaseCount('wa_logs', 0);
    }

    public function test_edit_menolak_peserta_dan_penggantian_tujuan_pada_route_baru_dan_lama(): void
    {
        $kadis = $this->kadis();
        $undangan = Undangan::factory()->create(['diteruskan_ke' => $kadis->id]);
        $peserta = UndanganPeserta::factory()->create(['undangan_id' => $undangan->id, 'user_id' => $kadis->id]);
        foreach ([Role::Arsiparis, Role::Admin] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $payload = $this->payload($kadis);
            unset($payload['diteruskan_ke']);
            foreach ([route('undangan.update', $undangan), '/'.$role->value.'/undangan/update/'.$undangan->id] as $url) {
                foreach (['peserta', 'peserta_user_ids', 'diteruskan_ke'] as $field) {
                    foreach ([[$kadis->id], [], null] as $input) {
                        $this->put($url, $payload + [$field => $input])->assertSessionHasErrors($field);
                    }
                }
            }
        }
        $this->assertDatabaseHas('undangan_pesertas', ['id' => $peserta->id, 'status_kehadiran' => 'menunggu_konfirmasi']);
        $this->assertDatabaseCount('undangan_pesertas', 1);
        $this->assertDatabaseCount('wa_logs', 0);
    }

    public function test_antrean_mendapat_satu_job_per_peserta_baru_dan_mengabaikan_submit_ulang(): void
    {
        Queue::fake();
        config(['saras.wa.queue' => true]);
        $kadis = $this->kadis();
        $this->actingAs(User::factory()->create(['role' => Role::Arsiparis]))
            ->post(route('undangan.store-mandiri'), $this->payload($kadis))->assertSessionHasNoErrors();
        Queue::assertPushedOn('wa', KirimNotifikasiWa::class);
        Queue::assertPushed(KirimNotifikasiWa::class, 1);
        $undangan = Undangan::sole();
        $pegawai = User::factory()->count(2)->create();
        $payload = ['peserta' => [$kadis->id, ...$pegawai->pluck('id')->all()]];
        $this->actingAs($kadis)->patch(route('undangan.peserta.update', $undangan), $payload)
            ->assertSessionHasNoErrors();
        Queue::assertPushed(KirimNotifikasiWa::class, 3);
        $this->patch(route('undangan.peserta.update', $undangan), $payload)->assertSessionHasNoErrors();
        Queue::assertPushed(KirimNotifikasiWa::class, 3);
    }

    public function test_wa_undangan_rahasia_tidak_memuat_detail_acara_atau_perihal(): void
    {
        $kadis = $this->kadis();
        $surat = SuratMasuk::factory()->create(['kategori' => KategoriSurat::Undangan, 'sifat_surat' => SifatSurat::Rahasia, 'perihal' => 'Perihal rahasia']);
        $this->actingAs(User::factory()->create(['role' => Role::Arsiparis]))
            ->post(route('undangan.lengkapi.store', $surat), $this->payload($kadis))->assertSessionHasNoErrors();
        $undangan = Undangan::sole();
        $pegawai = User::factory()->create(['no_whatsapp' => '08123456788']);
        $this->actingAs($kadis)->patch(route('undangan.peserta.update', $undangan), ['peserta' => [$kadis->id, $pegawai->id]])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('wa_logs', 2);
        foreach (WaLog::all() as $log) {
            $this->assertStringContainsString('RAHASIA', $log->isi_pesan);
            $this->assertStringNotContainsString('Rapat alur baru', $log->isi_pesan);
            $this->assertStringNotContainsString('Perihal rahasia', $log->isi_pesan);
            $this->assertStringNotContainsString('Tanggal:', $log->isi_pesan);
        }
    }

    public function test_kegagalan_gateway_wa_tidak_membatalkan_undangan_dan_peserta(): void
    {
        $gateway = Mockery::mock(WaGateway::class);
        $gateway->shouldReceive('kirim')->once()->andThrow(new RuntimeException('Gateway tidak tersedia'));
        $this->app->instance(WaGateway::class, $gateway);
        $kadis = $this->kadis();
        $this->actingAs(User::factory()->create(['role' => Role::Admin]))
            ->post(route('undangan.store-mandiri'), $this->payload($kadis))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseCount('undangans', 1);
        $this->assertDatabaseCount('undangan_pesertas', 1);
        $this->assertDatabaseHas('wa_logs', ['user_id' => $kadis->id, 'jenis_notifikasi' => 'undangan_baru', 'status_kirim' => 'gagal']);
    }

    public function test_kegagalan_antrean_tetap_menyimpan_undangan_dan_log_gagal(): void
    {
        config(['saras.wa.queue' => true]);
        Bus::partialMock()->shouldReceive('dispatch')->once()->andThrow(new RuntimeException('Antrean tidak tersedia'));
        $kadis = $this->kadis();
        $this->actingAs(User::factory()->create(['role' => Role::Admin]))
            ->post(route('undangan.store-mandiri'), $this->payload($kadis))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseCount('undangans', 1);
        $this->assertDatabaseCount('undangan_pesertas', 1);
        $this->assertDatabaseCount('wa_logs', 1);
        $this->assertDatabaseHas('wa_logs', ['user_id' => $kadis->id, 'jenis_notifikasi' => 'undangan_baru', 'status_kirim' => 'gagal']);
    }

    public function test_form_dapat_mencabut_semua_peserta_yang_belum_konfirmasi(): void
    {
        $kadis = $this->kadis();
        $undangan = Undangan::factory()->create(['diteruskan_ke' => $kadis->id]);
        UndanganPeserta::factory()->create(['undangan_id' => $undangan->id, 'user_id' => $kadis->id]);
        $this->actingAs($kadis)->patch(route('undangan.peserta.update', $undangan), ['_daftar_peserta' => '1'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseCount('undangan_pesertas', 0);
        $this->get(route('undangan.masuk'))->assertOk()->assertSee($undangan->nama_acara);
        $this->assertDatabaseCount('wa_logs', 0);
    }

    public function test_peserta_lama_yang_nonaktif_dapat_dipertahankan_atau_dicabut_tanpa_wa_baru(): void
    {
        $kadis = $this->kadis();
        $undangan = Undangan::factory()->create(['diteruskan_ke' => $kadis->id]);
        $row = UndanganPeserta::factory()->create(['undangan_id' => $undangan->id]);
        $row->user->update(['status' => 'nonaktif']);
        $this->actingAs($kadis)->patch(route('undangan.peserta.update', $undangan), ['peserta' => [$row->user_id]])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('undangan_pesertas', ['id' => $row->id]);
        $this->get(route('undangan.peserta.edit', $undangan))->assertOk()->assertSee($row->user->name);
        $this->patch(route('undangan.peserta.update', $undangan), ['peserta' => []])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('undangan_pesertas', ['id' => $row->id]);
        $this->assertDatabaseCount('wa_logs', 0);
    }

    public function test_undangan_lama_tanpa_tujuan_tidak_bisa_dikelola_kadis(): void
    {
        $undangan = Undangan::factory()->create();
        $kadis = $this->kadis();
        $this->actingAs($kadis)->get(route('undangan.peserta.edit', $undangan))->assertForbidden();
        $this->patch(route('undangan.peserta.update', $undangan), ['peserta' => [$kadis->id]])->assertForbidden();
    }

    public function test_penerusan_disposisi_tidak_menambah_peserta_pada_undangan_alur_baru(): void
    {
        $kadis = $this->kadis();
        $sekre = User::factory()->create(['role' => Role::Sekretaris]);
        $kabid = User::factory()->create(['role' => Role::KepalaBidang]);
        $surat = SuratMasuk::factory()->create(['kategori' => KategoriSurat::Undangan, 'diteruskan_ke' => $kadis->id]);
        $undangan = Undangan::factory()->create(['surat_masuk_id' => $surat->id, 'diteruskan_ke' => $kadis->id]);
        $node = Disposisi::factory()->create(['surat_masuk_id' => $surat->id, 'dari_user_id' => $kadis->id, 'kepada_user_id' => $sekre->id]);
        $this->actingAs($sekre)->post(route('disposisi.teruskan.store', $node), [
            'kepada_user_id' => $kabid->id, 'lainnya' => true, 'instruksi_lainnya' => 'Tindak lanjuti surat undangan.',
        ])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseMissing('undangan_pesertas', ['undangan_id' => $undangan->id, 'user_id' => $kabid->id]);
    }

    private function payload(User $kadis): array
    {
        return [
            'nama_acara' => 'Rapat alur baru', 'tanggal_pelaksanaan' => now()->addDay()->toDateString(),
            'waktu_mulai' => '09:00', 'tempat_acara' => 'Aula', 'jenis_pelaksanaan' => 'offline',
            'diteruskan_ke' => $kadis->id,
        ];
    }

    private function storeUrl(string $alur): string
    {
        return $alur === 'mandiri' ? route('undangan.store-mandiri') : route('undangan.lengkapi.store',
            SuratMasuk::factory()->create(['kategori' => KategoriSurat::Undangan]));
    }
}
