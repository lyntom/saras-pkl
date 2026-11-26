<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Bidang;
use App\Models\SubBagian;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RolePenggunaTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $data = []): array
    {
        return array_merge([
            'name' => 'Pegawai Uji', 'email' => 'pegawai@test.local',
            'username' => explode('@', $data['email'] ?? 'pegawai@test.local')[0],
            'password' => 'password123', 'password_confirmation' => 'password123',
            'role' => 'admin', 'status_jabatan' => 'definitif', 'status' => 'aktif',
        ], $data);
    }

    private function kirim(array $data, bool $edit = false)
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));

        return $edit
            ? $this->put(route('pengguna.update', User::factory()->create(['role' => Role::Admin])), $this->payload($data))
            : $this->post(route('pengguna.store'), $this->payload($data));
    }

    public static function modeProvider(): array
    {
        return ['tambah' => [false], 'edit' => [true]];
    }

    #[DataProvider('modeProvider')]
    public function test_form_menampilkan_delapan_role_dan_preview_read_only(bool $edit): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        $response = $this->get($edit
            ? route('pengguna.edit', User::factory()->create())
            : route('pengguna.create'))->assertOk();

        $dom = new DOMDocument;
        @$dom->loadHTML($response->getContent());
        $xpath = new DOMXPath($dom);
        $options = $xpath->query('//select[@name="role"]/option[@value!=""]');
        $this->assertCount(8, $options);
        $this->assertSame(array_column(Role::cases(), 'value'), array_map(fn ($node) => $node->getAttribute('value'), iterator_to_array($options)));
        $this->assertCount(3, $xpath->query('//select[@name="status_jabatan"]/option'));
        $this->assertCount(1, $xpath->query('//input[@id="jabatan_lengkap"][@readonly][not(@name)]'));
    }

    #[DataProvider('modeProvider')]
    public function test_kasubbag_tanpa_sub_bagian_ditolak(bool $edit): void
    {
        $bidang = Bidang::factory()->create(['nama_bidang' => 'Sekretariat']);
        $this->kirim(['role' => 'kepala_sub_bagian', 'bidang_id' => $bidang->id], $edit)
            ->assertSessionHasErrors('sub_bagian_id');
        $this->assertDatabaseMissing('users', ['email' => 'pegawai@test.local']);
    }

    #[DataProvider('modeProvider')]
    public function test_kabid_wajib_bidang_dan_tidak_boleh_sekretariat(bool $edit): void
    {
        $sekretariat = Bidang::factory()->create(['nama_bidang' => 'Sekretariat']);
        $this->kirim(['role' => 'kepala_bidang'], $edit)->assertSessionHasErrors('bidang_id');
        $this->kirim(['role' => 'kepala_bidang', 'bidang_id' => $sekretariat->id], $edit)->assertSessionHasErrors('bidang_id');
    }

    #[DataProvider('modeProvider')]
    public function test_pelaksana_wajib_bidang_dan_tidak_bisa_memakai_plt(bool $edit): void
    {
        $bidang = Bidang::factory()->create();
        foreach (['jafung', 'staf'] as $role) {
            $this->kirim(['role' => $role], $edit)->assertSessionHasErrors('bidang_id');
            $this->kirim(['role' => $role, 'bidang_id' => $bidang->id, 'status_jabatan' => 'plt'], $edit)
                ->assertSessionHasErrors('status_jabatan');
        }
    }

    #[DataProvider('modeProvider')]
    public function test_sekretaris_otomatis_sekretariat_dan_mengabaikan_jabatan_input(bool $edit): void
    {
        $sekretariat = Bidang::factory()->create(['nama_bidang' => 'Sekretariat']);
        $bidang = Bidang::factory()->create(['nama_bidang' => 'Perumahan']);
        $this->kirim([
            'role' => 'sekretaris', 'status_jabatan' => 'plh', 'bidang_id' => $bidang->id,
            'jabatan_lengkap' => 'Plt. Kepala Sub Bagian',
        ], $edit)->assertRedirect(route('pengguna.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'pegawai@test.local', 'role' => 'sekretaris', 'status_jabatan' => 'plh',
            'bidang_id' => $sekretariat->id, 'jabatan_lengkap' => 'Plh. Sekretaris', 'sub_bagian_id' => null,
        ]);
    }

    #[DataProvider('modeProvider')]
    public function test_kasubbag_jabatan_dibuat_dari_sub_bagian(bool $edit): void
    {
        $sekretariat = Bidang::factory()->create(['nama_bidang' => 'Sekretariat']);
        $sub = SubBagian::create(['bidang_id' => $sekretariat->id, 'nama_sub_bagian' => 'Umum']);
        $this->kirim([
            'role' => 'kepala_sub_bagian', 'status_jabatan' => 'plt', 'sub_bagian_id' => $sub->id,
            'jabatan_lengkap' => 'Jafung',
        ], $edit)->assertRedirect(route('pengguna.index'));
        $this->assertDatabaseHas('users', [
            'email' => 'pegawai@test.local', 'role' => 'kepala_sub_bagian', 'status_jabatan' => 'plt',
            'bidang_id' => $sekretariat->id, 'sub_bagian_id' => $sub->id, 'jabatan_lengkap' => 'Plt. Kepala Sub Bagian Umum',
        ]);
    }

    #[DataProvider('modeProvider')]
    public function test_role_lama_dan_status_tidak_valid_ditolak(bool $edit): void
    {
        $this->kirim(['role' => 'staf_teknis'], $edit)->assertSessionHasErrors('role');
        $this->kirim(['role' => 'kepala_dinas', 'status_jabatan' => 'sementara'], $edit)->assertSessionHasErrors('status_jabatan');
        $this->kirim(['role' => 'admin', 'status_jabatan' => 'plh'], $edit)->assertSessionHasErrors('status_jabatan');
    }

    public function test_semua_role_baru_bisa_disimpan_dengan_jabatan_otomatis(): void
    {
        $bidang = Bidang::factory()->create(['nama_bidang' => 'Perumahan']);
        Bidang::factory()->create(['nama_bidang' => 'Sekretariat']);
        $sub = SubBagian::create(['bidang_id' => $bidang->id, 'nama_sub_bagian' => 'Umum']);
        foreach (Role::cases() as $role) {
            $this->kirim([
                'email' => $role->value.'@test.local', 'role' => $role->value,
                'bidang_id' => $bidang->id,
                'sub_bagian_id' => $role === Role::KepalaSubBagian ? $sub->id : null,
            ])->assertRedirect(route('pengguna.index'));
            $user = User::where('email', $role->value.'@test.local')->firstOrFail();
            $this->assertSame($role, $user->role);
            $this->assertStringStartsWith($role->label(), $user->jabatan_lengkap);
        }
    }
}
