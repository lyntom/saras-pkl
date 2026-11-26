<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Disposisi;
use App\Models\SuratMasuk;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AllRolesPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /**
     * Test that all seeded users (16 users across all roles) can access their dashboard without error.
     */
    public function test_all_16_users_can_access_dashboard(): void
    {
        $users = User::all();
        $this->assertCount(16, $users);

        foreach ($users as $user) {
            $prefix = $user->viewPrefix();
            $response = $this->actingAs($user)->get("/{$prefix}/dashboard");

            $this->assertEquals(
                200,
                $response->status(),
                "Failed asserting dashboard status 200 for user {$user->email} with prefix {$prefix}. Status: {$response->status()}"
            );
        }
    }

    public function test_seeder_memakai_delapan_role_dan_status_jabatan_eksplisit(): void
    {
        foreach (Role::cases() as $role) {
            $users = User::where('role', $role->value)->orderBy('status_jabatan')->get();
            $this->assertSame($role->mendukungStatusJabatan() ? ['definitif', 'plh', 'plt'] : ['definitif'], $users->pluck('status_jabatan')->all());
            foreach ($users as $user) {
                $this->assertSame($role, $user->role);
            }
        }
        $this->assertSame(Role::Jafung, User::where('email', 'jafung@disperkim.test')->firstOrFail()->role);
        $this->assertSame(Role::KepalaSubBagian, User::where('email', 'kasubbag@disperkim.test')->firstOrFail()->role);
    }

    /**
     * Test that all non-admin & non-arsiparis users can access their disposisi / tugas page without error.
     */
    public function test_all_users_can_access_disposisi_or_tugas_page(): void
    {
        $users = User::all();

        foreach ($users as $user) {
            $prefix = $user->viewPrefix();

            if (in_array($prefix, ['admin', 'arsiparis'], true)) {
                continue;
            }

            $route = ($prefix === 'staf') ? "/{$prefix}/tugas" : "/{$prefix}/disposisi";
            $response = $this->actingAs($user)->get($route);

            $this->assertEquals(
                200,
                $response->status(),
                "Failed asserting disposisi/tugas status 200 for user {$user->email} on {$route}. Status: {$response->status()}"
            );

            if ($prefix === 'staf') {
                $response->assertViewHas('tugasSaya');
            } else {
                $response->assertViewHas('perluDisposisiAwal');
                $response->assertViewHas('tugasSaya');
                $response->assertViewHas('riwayatDisposisi');
            }
        }
    }

    /**
     * Test that Kadis, Plt Kadis, and Plh Kadis can access form disposisi buat without Call to undefined method pegawaiBawahan.
     */
    public function test_kadis_variants_can_access_disposisi_buat(): void
    {
        $kadisList = User::whereIn('email', [
            'kadis@disperkim.test',
            'plt.kadis@disperkim.test',
            'plh.kadis@disperkim.test',
        ])->get();

        $arsiparis = User::where('role', Role::Arsiparis)->first();

        foreach ($kadisList as $kadis) {
            $surat = SuratMasuk::factory()->create([
                'dicatat_oleh' => $arsiparis->id,
                'diteruskan_ke' => $kadis->id,
            ]);

            $prefix = $kadis->viewPrefix();
            $route = "/{$prefix}/disposisi/buat/{$surat->id}";
            $response = $this->actingAs($kadis)->get($route);

            $this->assertEquals(
                200,
                $response->status(),
                "Failed asserting disposisi buat status 200 for user {$kadis->email} on {$route}. Status: {$response->status()}"
            );

            $response->assertViewHas('tujuanOptions');
            $response->assertViewHas('instruksis');
        }
    }

    /**
     * Test that all intermediate leaders can access form disposisi teruskan.
     */
    public function test_intermediate_roles_can_access_disposisi_teruskan(): void
    {
        $roles = [
            'sekretaris@disperkim.test',
            'plt.sekretaris@disperkim.test',
            'plh.sekretaris@disperkim.test',
            'kabid@disperkim.test',
            'plt.kabid@disperkim.test',
            'plh.kabid@disperkim.test',
            'kasubbag@disperkim.test',
            'plt.kasubbag@disperkim.test',
            'plh.kasubbag@disperkim.test',
        ];

        $users = User::whereIn('email', $roles)->get();
        $arsiparis = User::where('role', Role::Arsiparis)->first();
        $kadis = User::where('role', Role::KepalaDinas)->first();

        foreach ($users as $user) {
            $surat = SuratMasuk::factory()->create([
                'dicatat_oleh' => $arsiparis->id,
                'diteruskan_ke' => $kadis->id,
            ]);

            $disposisi = Disposisi::factory()->create([
                'surat_masuk_id' => $surat->id,
                'dari_user_id' => $kadis->id,
                'kepada_user_id' => $user->id,
            ]);

            $prefix = $user->viewPrefix();
            $route = "/{$prefix}/disposisi/teruskan/{$disposisi->id}";
            $response = $this->actingAs($user)->get($route);

            $this->assertEquals(
                200,
                $response->status(),
                "Failed asserting disposisi teruskan status 200 for user {$user->email} on {$route}. Status: {$response->status()}"
            );

            $response->assertViewHas('tujuanOptions');
            $response->assertViewHas('instruksis');
        }
    }

    /**
     * Test that all users can access their undangan page with dynamic real DB data without dummy placeholders.
     */
    public function test_all_users_can_access_undangan_page(): void
    {
        $users = User::all();

        foreach ($users as $user) {
            $prefix = $user->viewPrefix();
            $route = "/{$prefix}/undangan";

            $response = $this->actingAs($user)->get($route);

            $this->assertEquals(
                200,
                $response->status(),
                "Failed asserting undangan status 200 for user {$user->email} on {$route}. Status: {$response->status()}"
            );

            if (in_array($prefix, ['admin', 'arsiparis'], true)) {
                $response->assertViewHas('undangans');
            } else {
                $response->assertViewHas('undanganSaya');
            }

            $response->assertDontSee('XXXXXXXXXXXXXXXXXXXXX');
        }
    }

    /**
     * Test that all users can access their profil page.
     */
    public function test_all_users_can_access_profil_page(): void
    {
        $users = User::all();

        foreach ($users as $user) {
            $prefix = $user->viewPrefix();
            $route = "/{$prefix}/profil";

            $response = $this->actingAs($user)->get($route);

            $this->assertEquals(
                200,
                $response->status(),
                "Failed asserting profil status 200 for user {$user->email} on {$route}. Status: {$response->status()}"
            );

            $response->assertViewHas('user');
        }
    }

    /**
     * Test that admin can manage accounts (kelola user), while arsiparis is forbidden (403).
     */
    public function test_admin_can_manage_accounts_while_arsiparis_is_forbidden(): void
    {
        $admin = User::where('email', 'admin@disperkim.test')->firstOrFail();
        $arsiparis = User::where('email', 'arsiparis@disperkim.test')->firstOrFail();

        // Admin can access
        $this->actingAs($admin)->get('/admin/kelola-user')->assertStatus(200)->assertViewHas('penggunas');
        $this->actingAs($admin)->get('/pengguna')->assertStatus(200)->assertViewHas('penggunas');

        // Arsiparis is forbidden from managing accounts
        $this->actingAs($arsiparis)->get('/admin/kelola-user')->assertStatus(403);
        $this->actingAs($arsiparis)->get('/pengguna')->assertStatus(403);
    }

    /**
     * Test that arsiparis role routes render properly for persuratan.
     */
    public function test_arsiparis_can_access_arsiparis_routes(): void
    {
        $arsiparis = User::where('email', 'arsiparis@disperkim.test')->firstOrFail();

        $routes = [
            '/arsiparis/dashboard',
            '/arsiparis/surat-masuk',
            '/arsiparis/surat-keluar',
            '/arsiparis/undangan',
            '/arsiparis/log-whatsapp',
            '/arsiparis/profil',
        ];

        foreach ($routes as $route) {
            $response = $this->actingAs($arsiparis)->get($route);
            $this->assertEquals(
                200,
                $response->status(),
                "Failed asserting status 200 for arsiparis on {$route}. Status: {$response->status()}"
            );
        }
    }
}
