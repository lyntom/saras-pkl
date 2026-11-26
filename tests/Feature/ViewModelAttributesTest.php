<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Disposisi;
use App\Models\LaporanDisposisiFile;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\Undangan;
use App\Models\UndanganPeserta;
use App\Models\User;
use App\Models\WaLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ViewModelAttributesTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_kadis_menampilkan_asal_nomor_dan_waktu_pencatatan_wita(): void
    {
        foreach (['definitif', 'plt', 'plh'] as $status) {
            $user = User::factory()->create(['role' => Role::KepalaDinas, 'status_jabatan' => $status]);
            $surat = SuratMasuk::factory()->create([
                'diteruskan_ke' => $user->id, 'asal_instansi' => 'Instansi Contoh', 'nomor_surat_asal' => 'SM/123/2026',
                'tanggal_diterima' => '2026-10-01', 'created_at' => '2026-11-24 13:45:00',
            ]);
            $this->actingAs($user)->get(url('/'.$user->viewPrefix().'/dashboard'))->assertOk()
                ->assertSee('Instansi Contoh')->assertSee('SM/123/2026')
                ->assertSee($surat->created_at->timezone('Asia/Makassar')->format('d/m/Y H:i').' WITA');
        }
    }

    public function test_atribut_model_yang_dipakai_di_semua_view_tersedia(): void
    {
        $variables = [
            'sm' => [SuratMasuk::class], 'suratMasuk' => [SuratMasuk::class], 'suratKeluar' => [SuratKeluar::class],
            'surat' => [SuratMasuk::class, SuratKeluar::class], 'item' => [SuratMasuk::class, SuratKeluar::class, Undangan::class],
            'undangan' => [Undangan::class], 'peserta' => [UndanganPeserta::class, User::class],
            'disposisi' => [Disposisi::class], 'disp' => [Disposisi::class], 'node' => [Disposisi::class],
            'user' => [User::class], 'pengguna' => [User::class], 'log' => [WaLog::class], 'file' => [LaporanDisposisiFile::class],
        ];
        $models = [];
        foreach (array_unique(array_merge(...array_values($variables))) as $class) {
            $model = new $class;
            $model->setRawAttributes(array_fill_keys(Schema::getColumnListing($model->getTable()), null));
            $models[$class] = $model;
        }

        $missing = [];
        foreach (File::allFiles(resource_path('views')) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            preg_match_all('/\$(\w+)\??->(\w+)(?!\w)(?!\s*\()/', File::get($file->getPathname()), $matches, PREG_SET_ORDER);
            foreach ($matches as [, $variable, $attribute]) {
                if (! isset($variables[$variable])) {
                    continue;
                }
                $available = false;
                foreach ($variables[$variable] as $class) {
                    $available = $available || $models[$class]->hasAttribute($attribute) || method_exists($models[$class], $attribute);
                }
                if (! $available) {
                    $missing[] = $file->getRelativePathname().": \${$variable}->{$attribute}";
                }
            }
        }
        $this->assertSame([], array_unique($missing));
    }
}
