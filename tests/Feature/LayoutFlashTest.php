<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusSurat;
use App\Models\Disposisi;
use App\Models\SuratMasuk;
use App\Models\Undangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LayoutFlashTest extends TestCase
{
    use RefreshDatabase;

    public function test_semua_layout_menampilkan_flash_error_dan_status(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        session()->flash('error', 'Pesan penolakan contoh');
        session()->flash('status', 'Pesan berhasil contoh');
        foreach (File::files(resource_path('views/layouts')) as $file) {
            if ($file->getFilename() === '_flash.blade.php') {
                continue;
            }
            $html = view('layouts.'.str_replace('.blade.php', '', $file->getFilename()))->render();
            $this->assertSame(1, substr_count($html, 'Pesan penolakan contoh'), $file->getFilename());
            $this->assertSame(1, substr_count($html, 'Pesan berhasil contoh'), $file->getFilename());
        }
    }

    public static function pencatatProvider(): array
    {
        return ['admin' => [Role::Admin, 'admin'], 'arsiparis' => [Role::Arsiparis, 'arsiparis']];
    }

    #[DataProvider('pencatatProvider')]
    public function test_surat_tanpa_disposisi_atau_agenda_terhapus_dan_pesan_terlihat(Role $role, string $prefix): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('surat-masuk/hapus.pdf', 'contoh');
        $surat = SuratMasuk::factory()->create(['file_scan' => 'surat-masuk/hapus.pdf']);
        $this->actingAs(User::factory()->create(['role' => $role]))
            ->delete(route('surat-masuk.destroy', $surat))->assertRedirect(route('surat-masuk.index'));
        $this->get(route('surat-masuk.index'))->assertOk()->assertSee('Surat masuk berhasil dihapus.');
        $this->assertDatabaseMissing('surat_masuks', ['id' => $surat->id]);
        Storage::disk('public')->assertMissing('surat-masuk/hapus.pdf');

        $surat = SuratMasuk::factory()->create();
        $deleteUrl = $prefix === 'admin' ? "/admin/surat-masuk/delete/{$surat->id}" : route('surat-masuk.destroy', $surat);
        $indexUrl = $prefix === 'admin' ? url('/admin/surat-masuk') : route('surat-masuk.index');
        $this->delete($deleteUrl)->assertRedirect($indexUrl);
        $this->get($indexUrl)->assertOk()->assertSee('Surat masuk berhasil dihapus.');
        $this->assertDatabaseMissing('surat_masuks', ['id' => $surat->id]);
    }

    #[DataProvider('pencatatProvider')]
    public function test_surat_dengan_disposisi_atau_agenda_ditolak_dengan_pesan(Role $role, string $prefix): void
    {
        $this->actingAs(User::factory()->create(['role' => $role]));
        foreach (['disposisi', 'agenda'] as $relation) {
            $surat = SuratMasuk::factory()->create(['status' => StatusSurat::Proses]);
            if ($relation === 'disposisi') {
                Disposisi::factory()->create(['surat_masuk_id' => $surat->id]);
            } else {
                Undangan::factory()->create(['surat_masuk_id' => $surat->id]);
            }
            $deleteUrl = $prefix === 'admin' ? "/admin/surat-masuk/delete/{$surat->id}" : route('surat-masuk.destroy', $surat);
            $indexUrl = $prefix === 'admin' ? url('/admin/surat-masuk') : route('surat-masuk.index');
            $this->delete($deleteUrl)->assertRedirect($indexUrl);
            $this->get($indexUrl)->assertOk()
                ->assertSee('Surat masuk tidak dapat dihapus karena sudah memiliki riwayat disposisi atau agenda undangan.');
            $this->assertDatabaseHas('surat_masuks', ['id' => $surat->id]);
        }
    }
}
