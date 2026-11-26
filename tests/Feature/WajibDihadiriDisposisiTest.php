<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Disposisi;
use App\Models\Instruksi;
use App\Models\SuratMasuk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WajibDihadiriDisposisiTest extends TestCase
{
    use RefreshDatabase;

    public static function statusProvider(): array
    {
        return ['definitif' => ['definitif'], 'plt' => ['plt'], 'plh' => ['plh']];
    }

    public static function selainKadisProvider(): array
    {
        $cases = [];
        foreach ([Role::Sekretaris, Role::KepalaBidang, Role::KepalaSubBagian] as $role) {
            foreach (self::statusProvider() as [$status]) {
                foreach (['dicentang' => '1', 'teks invalid' => 'kiriman-manual', 'array invalid' => ['1']] as $nama => $nilai) {
                    $cases[$role->value.' '.$status.' '.$nama] = [$role, $status, $nilai];
                }
            }
        }

        return $cases;
    }

    #[DataProvider('statusProvider')]
    public function test_kadis_melihat_checkbox_dan_bisa_mewajibkan_hadir(string $status): void
    {
        Queue::fake();
        $kadis = User::factory()->create(['role' => Role::KepalaDinas, 'status_jabatan' => $status]);
        $sekretaris = User::factory()->create(['role' => Role::Sekretaris]);
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);

        $this->actingAs($kadis)->get(route('disposisi.create', $surat))->assertOk()
            ->assertSee('name="wajib_dihadiri"', false);
        $this->post(route('disposisi.store', $surat), [
            'kepada_user_id' => $sekretaris->id,
            'sifat_surat' => 'biasa',
            'instruksi' => [Instruksi::factory()->create()->id],
            'wajib_dihadiri' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $node = $surat->disposisiAwal()->firstOrFail();
        $this->assertTrue($node->wajib_dihadiri);
        $this->assertFalse($sekretaris->can('teruskan', $node));
        $this->assertTrue($sekretaris->can('lapor', $node));
    }

    #[DataProvider('selainKadisProvider')]
    public function test_selain_kadis_tidak_melihat_checkbox_dan_kiriman_manual_diabaikan(Role $role, string $status, mixed $nilai): void
    {
        Queue::fake();
        $pengirim = User::factory()->create(['role' => $role, 'status_jabatan' => $status]);
        $penerima = User::factory()->create(['role' => $role->teruskanKe()[0]]);
        $node = Disposisi::factory()->create(['kepada_user_id' => $pengirim->id]);

        $this->actingAs($pengirim)->withSession(['_old_input' => ['wajib_dihadiri' => '1']])
            ->get(route('disposisi.teruskan.create', $node))->assertOk()
            ->assertDontSee('name="wajib_dihadiri"', false);
        $this->post(route('disposisi.teruskan.store', $node), [
            'kepada_user_id' => $penerima->id,
            'instruksi' => [Instruksi::factory()->create()->id],
            'wajib_dihadiri' => $nilai,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $anak = $node->children()->sole();
        $this->assertSame($penerima->id, $anak->kepada_user_id);
        $this->assertFalse($anak->wajib_dihadiri);
    }

    public static function pimpinanBawahanProvider(): array
    {
        $cases = [];
        foreach ([Role::KepalaBidang, Role::KepalaSubBagian] as $role) {
            foreach (self::statusProvider() as [$status]) {
                $cases[$role->value.' '.$status] = [$role, $status];
            }
        }

        return $cases;
    }

    #[DataProvider('pimpinanBawahanProvider')]
    public function test_flag_lama_pada_kabid_dan_kasubbag_tidak_membuka_laporan(Role $role, string $status): void
    {
        $user = User::factory()->create(['role' => $role, 'status_jabatan' => $status]);
        $node = Disposisi::factory()->create(['kepada_user_id' => $user->id, 'wajib_dihadiri' => true]);
        Disposisi::factory()->anakDari($node)->create();

        $this->assertTrue($user->can('teruskan', $node));
        $this->assertFalse($user->can('lapor', $node));
        $this->actingAs($user)->get(route('laporan.create', $node))->assertForbidden();
        $this->post(route('laporan.store', $node), ['uraian_hasil' => 'Laporan manual'])->assertForbidden();
        $prefix = $user->viewPrefix();
        $this->get('/'.$prefix.'/laporan/buat')->assertNotFound();
        $this->post('/'.$prefix.'/laporan/store', ['uraian_hasil' => 'Laporan manual'])->assertNotFound();
        $this->assertDatabaseCount('laporan_disposisis', 0);
    }
}
