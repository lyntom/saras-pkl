<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PenghapusanAuditAkunTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrasi_menghapus_riwayat_audit_dan_mempertahankan_akun_dan_sesi(): void
    {
        $this->assertFalse(Schema::hasTable('audit_logs'));
        $admin = User::factory()->create(['role' => Role::Admin]);
        $akun = $admin->fresh()->getAttributes();
        DB::table('sessions')->insert([
            'id' => 'admin', 'user_id' => $admin->id, 'payload' => '', 'last_activity' => time(),
        ]);
        $migration = require database_path('migrations/2026_11_25_000003_drop_audit_logs_table.php');
        $migration->down();
        DB::table('audit_logs')->insert([
            'actor_id' => $admin->id, 'target_id' => $admin->id, 'aksi' => 'ubah_role',
        ]);

        $migration->up();
        $migration->up();

        $this->assertFalse(Schema::hasTable('audit_logs'));
        $this->assertSame($akun, $admin->fresh()->getAttributes());
        $this->assertDatabaseHas('sessions', ['id' => 'admin', 'user_id' => $admin->id]);
    }

    public function test_halaman_audit_sudah_tidak_tersedia(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));

        $this->get('/audit-log')->assertNotFound();
        $this->get('/admin/audit-log')->assertNotFound();
    }

    public function test_kelola_user_admin_dan_kanonis_tanpa_menu_audit(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        $page = $this->get(route('pengguna.index'))->assertOk()
            ->assertSee('Kelola User')->assertDontSee('Audit Akun')->assertDontSee('/admin/audit-log');
        $this->get('/admin/kelola-user')->assertOk()
            ->assertSee('Kelola User')->assertDontSee('Audit Akun')->assertDontSee('/admin/audit-log');
        $html = view('pengguna.index', $page->original->getData())->render();

        $this->assertStringContainsString('Kelola User', $html);
        $this->assertStringNotContainsString('Audit Akun', $html);
        $this->assertStringNotContainsString('/admin/audit-log', $html);
    }
}
