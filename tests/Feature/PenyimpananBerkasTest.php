<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusDisposisi;
use App\Enums\StatusSurat;
use App\Jobs\KirimNotifikasiWa;
use App\Models\Disposisi;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class PenyimpananBerkasTest extends TestCase
{
    use RefreshDatabase;

    public static function suratProvider(): array
    {
        return ['surat masuk' => [true], 'surat keluar' => [false]];
    }

    public static function fotoProvider(): array
    {
        return ['profil lengkap' => [true], 'foto terpisah' => [false]];
    }

    #[DataProvider('suratProvider')]
    public function test_gagal_storage_tidak_menghapus_file_lama_atau_mengubah_data_surat(bool $masuk): void
    {
        $disk = Storage::fake('public');
        [$surat, $field, $folder, $payload] = $this->surat($masuk);
        $disk->put($surat->$field, 'file lama');
        $this->gagalkanStorage($disk);
        $payload[$field] = UploadedFile::fake()->create('baru.pdf', 10, 'application/pdf');

        $this->actingAs(User::factory()->create(['role' => Role::Arsiparis]))
            ->put(route($folder.'.update', $surat), $payload)->assertSessionHasErrors($field);
        $this->assertSame($folder.'/lama.pdf', $surat->fresh()->$field);
        $this->assertNotSame('Perihal diperbarui', $surat->fresh()->perihal);
        $disk->assertExists($folder.'/lama.pdf');
    }

    #[DataProvider('suratProvider')]
    public function test_file_kosong_saat_edit_mempertahankan_file_lama(bool $masuk): void
    {
        $disk = Storage::fake('public');
        [$surat, $field, $folder, $payload] = $this->surat($masuk);
        $disk->put($surat->$field, 'file lama');
        $payload[$field] = null;

        $this->actingAs(User::factory()->create(['role' => Role::Arsiparis]))
            ->put(route($folder.'.update', $surat), $payload)->assertSessionHasNoErrors();
        $this->assertSame($folder.'/lama.pdf', $surat->fresh()->$field);
        $this->assertSame('Perihal diperbarui', $surat->fresh()->perihal);
        $disk->assertExists($folder.'/lama.pdf');
    }

    #[DataProvider('suratProvider')]
    public function test_gagal_storage_saat_pencatatan_tidak_membuat_surat(bool $masuk): void
    {
        $disk = Storage::fake('public');
        [$surat, $field, $folder, $payload] = $this->surat($masuk, false);
        $this->gagalkanStorage($disk);
        $payload[$field] = UploadedFile::fake()->create('baru.pdf', 10, 'application/pdf');

        $this->actingAs(User::factory()->create(['role' => Role::Arsiparis]))
            ->post(route($folder.'.store'), $payload)->assertSessionHasErrors($field);
        $this->assertDatabaseCount($surat->getTable(), 0);
    }

    #[DataProvider('suratProvider')]
    public function test_penggantian_berhasil_membersihkan_file_lama(bool $masuk): void
    {
        $disk = Storage::fake('public');
        [$surat, $field, $folder, $payload] = $this->surat($masuk);
        $disk->put($surat->$field, 'file lama');
        $payload[$field] = UploadedFile::fake()->create('baru.pdf', 10, 'application/pdf');

        $this->actingAs(User::factory()->create(['role' => Role::Arsiparis]))
            ->put(route($folder.'.update', $surat), $payload)->assertSessionHasNoErrors();
        $disk->assertMissing($folder.'/lama.pdf');
        $disk->assertExists($surat->fresh()->$field);
        $this->assertCount(1, $disk->allFiles($folder));
    }

    #[DataProvider('fotoProvider')]
    public function test_gagal_storage_tidak_menghapus_foto_lama(bool $profilLengkap): void
    {
        $disk = Storage::fake('public');
        $user = User::factory()->create(['foto_profil' => 'foto-profil/lama.jpg']);
        $disk->put($user->foto_profil, 'foto lama');
        $this->gagalkanStorage($disk);
        $payload = ['foto_profil' => UploadedFile::fake()->image('baru.jpg'), 'name' => 'Nama baru'];
        $this->actingAs($user);
        $response = $profilLengkap
            ? $this->put(route('profil.update'), $payload)
            : $this->post(route('profil.foto.update'), $payload);

        $response->assertSessionHasErrors('foto_profil');
        $this->assertSame('foto-profil/lama.jpg', $user->fresh()->foto_profil);
        $this->assertNotSame('Nama baru', $user->fresh()->name);
        $disk->assertExists('foto-profil/lama.jpg');
    }

    public function test_kegagalan_lampiran_kedua_membatalkan_laporan_dan_membersihkan_file_pertama(): void
    {
        $disk = Storage::fake('public');
        $staf = User::factory()->create(['role' => Role::Staf]);
        $surat = SuratMasuk::factory()->create(['status' => StatusSurat::Proses]);
        $node = Disposisi::factory()->create(['kepada_user_id' => $staf->id, 'surat_masuk_id' => $surat->id]);
        $this->gagalkanStorage($disk, 2);

        $this->actingAs($staf)->post(route('laporan.store', $node), [
            'uraian_hasil' => 'Laporan dengan dua lampiran.',
            'lampiran' => [
                UploadedFile::fake()->create('pertama.pdf', 10, 'application/pdf'),
                UploadedFile::fake()->create('kedua.pdf', 10, 'application/pdf'),
            ],
        ])->assertSessionHasErrors('lampiran.1');

        $this->assertDatabaseCount('laporan_disposisis', 0);
        $this->assertDatabaseCount('laporan_disposisi_files', 0);
        $this->assertSame(StatusDisposisi::Diteruskan, $node->fresh()->status);
        $this->assertSame(StatusSurat::Proses, $surat->fresh()->status);
        $this->assertCount(0, $disk->allFiles('laporan-disposisi'));
    }

    public function test_kegagalan_database_saat_penggantian_tidak_menghilangkan_file_lama(): void
    {
        $disk = Storage::fake('public');
        [$surat, $field, $folder, $payload] = $this->surat(true);
        $disk->put($surat->$field, 'file lama');
        $payload[$field] = UploadedFile::fake()->create('baru.pdf', 10, 'application/pdf');
        SuratMasuk::updating(fn () => throw new RuntimeException('Simulasi database gagal.'));

        try {
            $this->actingAs(User::factory()->create(['role' => Role::Arsiparis]))
                ->put(route('surat-masuk.update', $surat), $payload)->assertStatus(500);
        } finally {
            SuratMasuk::flushEventListeners();
        }

        $this->assertSame('surat-masuk/lama.pdf', $surat->fresh()->file_scan);
        $disk->assertExists('surat-masuk/lama.pdf');
        $this->assertCount(1, $disk->allFiles('surat-masuk'));
    }

    #[DataProvider('suratProvider')]
    public function test_kegagalan_database_saat_hapus_tidak_menghilangkan_file(bool $masuk): void
    {
        $disk = Storage::fake('public');
        [$surat, $field, $folder] = $this->surat($masuk);
        $disk->put($surat->$field, 'file lama');
        $class = $surat::class;
        $class::deleting(fn () => throw new RuntimeException('Simulasi penghapusan gagal.'));

        try {
            $this->actingAs(User::factory()->create(['role' => Role::Arsiparis]))
                ->delete(route($folder.'.destroy', $surat))->assertStatus(500);
        } finally {
            $class::flushEventListeners();
        }

        $this->assertNotNull($surat->fresh());
        $disk->assertExists($folder.'/lama.pdf');
    }

    private function gagalkanStorage(FilesystemAdapter $disk, int $gagalPada = 1): void
    {
        $panggilan = 0;
        $fault = Mockery::mock($disk);
        $fault->shouldReceive('putFileAs')->andReturnUsing(function (...$args) use ($disk, $gagalPada, &$panggilan) {
            return ++$panggilan === $gagalPada ? false : $disk->putFileAs(...$args);
        });
        Storage::set('public', $fault);
    }

    private function surat(bool $masuk, bool $persist = true): array
    {
        Bus::fake([KirimNotifikasiWa::class]);
        $folder = $masuk ? 'surat-masuk' : 'surat-keluar';
        $field = $masuk ? 'file_scan' : 'file_dokumen';
        $factory = $masuk ? SuratMasuk::factory()->state(['diteruskan_ke' => null]) : SuratKeluar::factory();
        /** @var Model $surat */
        $surat = $persist ? $factory->create([$field => $folder.'/lama.pdf']) : $factory->make();
        $payload = ['perihal' => 'Perihal diperbarui', 'tanggal_surat' => $surat->tanggal_surat->toDateString()];
        $payload += $masuk ? [
            'nomor_surat_asal' => $surat->nomor_surat_asal,
            'tanggal_diterima' => $surat->tanggal_diterima->toDateString(),
            'asal_instansi' => $surat->asal_instansi,
        ] : [
            'nomor_surat' => $surat->nomor_surat,
            'instansi_tujuan' => $surat->instansi_tujuan,
            'bidang_pembuat_id' => $surat->bidang_pembuat_id,
        ];

        return [$surat, $field, $folder, $payload];
    }
}
