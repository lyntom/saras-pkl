<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusUser;
use App\Models\Disposisi;
use App\Models\Instruksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleDisposisiTest extends TestCase
{
    use RefreshDatabase;

    public static function pelaksanaProvider(): array
    {
        return ['Jafung' => [Role::Jafung], 'Staf' => [Role::Staf]];
    }

    #[DataProvider('pelaksanaProvider')]
    public function test_kasubbag_bisa_meneruskan_ke_pelaksana(Role $role): void
    {
        $kasubbag = User::factory()->create(['role' => Role::KepalaSubBagian, 'jabatan_lengkap' => 'Teks bukan Kasubbag']);
        $pelaksana = User::factory()->create(['role' => $role, 'jabatan_lengkap' => 'Kepala Bidang']);
        $node = Disposisi::factory()->create(['kepada_user_id' => $kasubbag->id]);

        $this->actingAs($kasubbag)->get(route('disposisi.teruskan.create', $node))
            ->assertOk()->assertViewHas('tujuanOptions', fn ($users) => $users->contains($pelaksana));
        $this->post(route('disposisi.teruskan.store', $node), ['instruksi' => [Instruksi::factory()->create()->id], 'kepada_user_id' => $pelaksana->id])
            ->assertRedirect(route('surat-masuk.disposisi', $node->surat_masuk_id));
        $this->assertDatabaseHas('disposisis', ['parent_id' => $node->id, 'kepada_user_id' => $pelaksana->id]);
    }

    #[DataProvider('pelaksanaProvider')]
    public function test_kabid_tidak_bisa_meneruskan_ke_kasubbag(Role $role): void
    {
        $kabid = User::factory()->create(['role' => Role::KepalaBidang, 'jabatan_lengkap' => 'Kasubbag']);
        $kasubbag = User::factory()->create(['role' => Role::KepalaSubBagian]);
        $pelaksana = User::factory()->create(['role' => $role]);
        $node = Disposisi::factory()->create(['kepada_user_id' => $kabid->id]);

        $this->actingAs($kabid)->get(route('disposisi.teruskan.create', $node))
            ->assertOk()->assertViewHas('tujuanOptions', fn ($users) => $users->contains($pelaksana) && ! $users->contains($kasubbag));
        $this->post(route('disposisi.teruskan.store', $node), ['instruksi' => [Instruksi::factory()->create()->id], 'kepada_user_id' => $kasubbag->id])
            ->assertSessionHasErrors('kepada_user_id');
        $this->assertDatabaseCount('disposisis', 1);
    }

    #[DataProvider('pelaksanaProvider')]
    public function test_pelaksana_tidak_bisa_meneruskan_dan_tombol_tidak_muncul(Role $role): void
    {
        $pelaksana = User::factory()->create(['role' => $role, 'jabatan_lengkap' => 'Plt. Kepala Sub Bagian']);
        $node = Disposisi::factory()->create(['kepada_user_id' => $pelaksana->id]);

        $this->assertFalse($pelaksana->bisaMeneruskan());
        $this->assertCount(0, User::query()->bawahanDisposisi($pelaksana)->get());
        $this->actingAs($pelaksana)->get(route('disposisi.teruskan.create', $node))->assertForbidden();
        $this->post(route('disposisi.teruskan.store', $node), ['instruksi' => [Instruksi::factory()->create()->id], 'kepada_user_id' => User::factory()->create()->id])->assertForbidden();
        $this->from(route('disposisi.index'))->get(route('surat-masuk.disposisi', $node->surat_masuk_id))->assertOk()
            ->assertDontSee(route('disposisi.teruskan.create', $node));
        $this->assertTrue($pelaksana->can('lapor', $node));
        $this->assertDatabaseCount('disposisis', 1);
    }

    public function test_array_tujuan_ditolak_dan_tidak_membuat_node(): void
    {
        $kasubbag = User::factory()->create(['role' => Role::KepalaSubBagian]);
        $jafung = User::factory()->create(['role' => Role::Jafung]);
        $node = Disposisi::factory()->create(['kepada_user_id' => $kasubbag->id]);
        $this->actingAs($kasubbag)->post(route('disposisi.teruskan.store', $node), [
            'instruksi' => [Instruksi::factory()->create()->id],
            'kepada_user_id' => [$jafung->id],
        ])->assertSessionHasErrors('kepada_user_id');
        $this->assertCount(0, $node->children);
    }

    public function test_pelaksana_nonaktif_ditolak_dan_tidak_muncul_di_tujuan(): void
    {
        $kasubbag = User::factory()->create(['role' => Role::KepalaSubBagian]);
        $jafung = User::factory()->create(['role' => Role::Jafung, 'status' => StatusUser::Nonaktif]);
        $node = Disposisi::factory()->create(['kepada_user_id' => $kasubbag->id]);
        $this->assertFalse(User::query()->bawahanDisposisi($kasubbag)->whereKey($jafung)->exists());
        $this->actingAs($kasubbag)->post(route('disposisi.teruskan.store', $node), ['instruksi' => [Instruksi::factory()->create()->id], 'kepada_user_id' => $jafung->id])
            ->assertSessionHasErrors('kepada_user_id');
        $this->assertDatabaseCount('disposisis', 1);
    }
}
