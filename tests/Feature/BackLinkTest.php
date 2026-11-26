<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Disposisi;
use App\Models\Instruksi;
use App\Models\SuratMasuk;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BackLinkTest extends TestCase
{
    use RefreshDatabase;

    public static function roleProvider(): array
    {
        $cases = [];
        foreach (Role::cases() as $role) {
            foreach ($role->mendukungStatusJabatan() ? ['definitif', 'plt', 'plh'] : ['definitif'] as $status) {
                $cases[$role->value.' '.$status] = [$role, $status];
            }
        }

        return $cases;
    }

    private function assertBackLink($response, string $expected): void
    {
        $response->assertOk();
        $dom = new DOMDocument;
        @$dom->loadHTML($response->getContent());
        $links = (new DOMXPath($dom))->query('//a[@data-back-link]');
        $this->assertGreaterThan(0, $links->length);
        $this->assertSame($expected, $links->item(0)->getAttribute('href'));
        $this->get($expected)->assertOk();
    }

    #[DataProvider('roleProvider')]
    public function test_profil_selalu_kembali_ke_dashboard_role_setelah_simpan_password_dan_validasi(Role $role, string $status): void
    {
        $user = User::factory()->create(['role' => $role, 'status_jabatan' => $status, 'password' => 'password']);
        $dashboard = url('/'.$user->viewPrefix().'/dashboard');
        $this->actingAs($user);
        $this->assertBackLink($this->from('https://example.test/asing')->get(route('profil.edit')), $dashboard);

        $this->put(route('profil.update'), ['name' => 'Nama Baru'])->assertRedirect(route('profil.edit'));
        $this->assertBackLink($this->get(route('profil.edit')), $dashboard);

        $this->put(route('profil.password'), ['current_password' => 'password', 'password' => 'password-baru', 'password_confirmation' => 'password-baru'])
            ->assertRedirect(route('profil.edit'));
        $this->assertBackLink($this->get(route('profil.edit')), $dashboard);

        $this->from(route('profil.edit'))->put(route('profil.update'), ['name' => ''])->assertSessionHasErrors('name');
        $this->assertBackLink($this->get(route('profil.edit')), $dashboard);
        $this->from(route('profil.edit'))->put(route('profil.password'), ['current_password' => 'salah', 'password' => 'password-lain', 'password_confirmation' => 'password-lain'])
            ->assertSessionHasErrors('current_password');
        $this->assertBackLink($this->get(route('profil.edit')), $dashboard);
    }

    public function test_kembali_setelah_buat_teruskan_dan_laporan_menuju_daftar_yang_bisa_diakses(): void
    {
        $kadis = User::factory()->create(['role' => Role::KepalaDinas]);
        $sekretaris = User::factory()->create(['role' => Role::Sekretaris]);
        $kabid = User::factory()->create(['role' => Role::KepalaBidang]);
        $staf = User::factory()->create(['role' => Role::Staf]);
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);
        $instruksi = Instruksi::factory()->create();

        $this->actingAs($kadis);
        $this->assertBackLink($this->get(route('disposisi.create', $surat)), route('disposisi.index'));
        $this->post(route('disposisi.store', $surat), ['sifat_surat' => 'biasa', 'kepada_user_id' => $sekretaris->id, 'instruksi' => [$instruksi->id]])->assertRedirect();
        $this->assertBackLink($this->get(route('surat-masuk.disposisi', $surat)), route('disposisi.index'));

        $awal = $surat->disposisis()->firstOrFail();
        $this->actingAs($sekretaris);
        $this->assertBackLink($this->get(route('disposisi.teruskan.create', $awal)), route('disposisi.index'));
        $this->post(route('disposisi.teruskan.store', $awal), ['instruksi' => [Instruksi::factory()->create()->id], 'kepada_user_id' => $kabid->id, 'wajib_dihadiri' => true])->assertRedirect();
        $this->assertBackLink($this->get(route('surat-masuk.disposisi', $surat)), route('disposisi.index'));

        $node = Disposisi::where('kepada_user_id', $kabid->id)->firstOrFail();
        $this->actingAs($kabid);
        $this->assertBackLink($this->get(route('disposisi.teruskan.create', $node)), route('disposisi.index'));
        $this->post(route('disposisi.teruskan.store', $node), ['instruksi' => [$instruksi->id], 'kepada_user_id' => $staf->id])->assertRedirect();
        $node = Disposisi::where('kepada_user_id', $staf->id)->firstOrFail();
        $this->actingAs($staf);
        $this->assertBackLink($this->get(route('laporan.create', $node)), route('disposisi.index'));
        $this->post(route('laporan.store', $node), ['uraian_hasil' => 'Sudah dikerjakan'])->assertRedirect();
        $this->assertBackLink($this->get(route('surat-masuk.disposisi', $surat)), route('disposisi.index'));

        foreach ([Role::Admin, Role::Arsiparis] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->assertBackLink($this->get(route('surat-masuk.disposisi', $surat)), route('surat-masuk.index'));
        }
    }
}
