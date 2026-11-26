<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Bidang;
use App\Models\Disposisi;
use App\Models\SubBagian;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RoleMigrationTest extends TestCase
{
    // Uji perubahan skema di luar transaksi, seperti migrator SQLite Laravel.
    use DatabaseMigrations;

    public function test_migration_memetakan_data_lama_dan_mempertahankan_data_pengguna(): void
    {
        $migration = require database_path('migrations/2026_11_24_000001_separate_user_roles_and_status_jabatan.php');
        $migration->down();

        $cases = [
            ['kepala_bidang', 'Kepala Bidang Perumahan', 'kepala_bidang', 'definitif'],
            ['kepala_bidang', '  PLT.Kepala  Sub Bagian Umum ', 'kepala_sub_bagian', 'plt'],
            ['kepala_bidang', 'Plh. Kasubbag Keuangan', 'kepala_sub_bagian', 'plh'],
            ['staf_teknis', 'Jafung Ahli Muda', 'jafung', 'definitif'],
            ['staf_teknis', 'Jabatan Fungsional', 'jafung', 'definitif'],
            ['staf_teknis', null, 'staf', 'definitif'],
            ['kepala_dinas', 'Plh.Kepala Dinas', 'kepala_dinas', 'plh'],
            ['sekretaris', 'PLT Sekretaris', 'sekretaris', 'plt'],
            ['admin', 'Administrator', 'admin', 'definitif'],
            ['arsiparis', 'Arsiparis', 'arsiparis', 'definitif'],
            ['kepala_bidang', 'Kepala Bidang (Plt)', 'kepala_bidang', 'definitif'],
        ];

        foreach ($cases as $index => [$role, $jabatan]) {
            DB::table('users')->insert([
                'username' => "legacy{$index}", 'name' => "Pegawai {$index}", 'email' => "legacy{$index}@test.local",
                'password' => 'hash-tetap', 'role' => $role, 'jabatan_lengkap' => $jabatan,
            ]);
        }

        $migration->up();

        foreach ($cases as $index => [$oldRole, $jabatan, $role, $status]) {
            $this->assertDatabaseHas('users', [
                'email' => "legacy{$index}@test.local", 'role' => $role,
                'status_jabatan' => $status, 'jabatan_lengkap' => $jabatan, 'password' => 'hash-tetap',
            ]);
            $this->assertSame(Role::from($role), User::where('email', "legacy{$index}@test.local")->first()->role);
        }

        $this->assertTrue(Schema::hasColumn('users', 'status_jabatan'));
        foreach (Role::cases() as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->assertSame($role, $user->fresh()->role);
            $this->assertSame('definitif', $user->fresh()->status_jabatan);
        }

        DB::table('users')->insert(['username' => 'default', 'name' => 'Default DB', 'email' => 'default@test.local', 'password' => 'hash', 'role' => 'jafung']);
        $this->assertDatabaseHas('users', ['email' => 'default@test.local', 'status_jabatan' => 'definitif']);
    }

    public function test_migration_mempertahankan_foreign_key_dan_relasi_arsip(): void
    {
        $bidang = Bidang::factory()->create();
        $subBagian = SubBagian::create(['bidang_id' => $bidang->id, 'nama_sub_bagian' => 'Umum']);
        $user = User::factory()->create([
            'role' => Role::KepalaSubBagian, 'status_jabatan' => 'plt', 'jabatan_lengkap' => 'Plt. Kepala Sub Bagian Umum',
            'bidang_id' => $bidang->id, 'sub_bagian_id' => $subBagian->id,
        ]);
        $node = Disposisi::factory()->create(['kepada_user_id' => $user->id]);
        $migration = require database_path('migrations/2026_11_24_000001_separate_user_roles_and_status_jabatan.php');
        $migration->down();
        $migration->up();

        $this->assertDatabaseHas('users', [
            'id' => $user->id, 'role' => 'kepala_sub_bagian', 'status_jabatan' => 'plt',
            'bidang_id' => $bidang->id, 'sub_bagian_id' => $subBagian->id,
        ]);
        $this->assertSame($user->id, $node->fresh()->kepadaUser->id);
        $this->assertCount(2, Schema::getForeignKeys('users'));

        $subBagian->delete();
        $this->assertNull($user->fresh()->sub_bagian_id);
        $bidang->delete();
        $this->assertNull($user->fresh()->bidang_id);
    }

    public function test_mapping_tidak_diulang_saat_jabatan_teks_diubah(): void
    {
        $user = User::factory()->create(['role' => Role::KepalaBidang, 'status_jabatan' => 'definitif']);
        $user->update(['jabatan_lengkap' => 'Plh. Kepala Sub Bagian']);
        $this->assertSame(Role::KepalaBidang, $user->fresh()->role);
        $this->assertSame('definitif', $user->fresh()->status_jabatan);
        $this->assertSame('kabid', $user->fresh()->viewPrefix());
    }

    public function test_migration_menghasilkan_sql_mysql_yang_valid(): void
    {
        config(['database.connections.role_mysql_compile' => [
            'driver' => 'mysql', 'database' => 'saras_compile_only', 'prefix' => '', 'version' => '8.0.36',
        ]]);
        $originalConnection = DB::getDefaultConnection();
        $originalSchema = Schema::getFacadeRoot();
        $mysql = DB::connection('role_mysql_compile');
        $migration = require database_path('migrations/2026_11_24_000001_separate_user_roles_and_status_jabatan.php');

        try {
            DB::setDefaultConnection('role_mysql_compile');
            Schema::swap($mysql->getSchemaBuilder());
            // Pretend menjalankan kode migration dan compiler MySQL tanpa server eksternal.
            $queries = $mysql->pretend(fn () => $migration->up());
            $sql = implode("\n", array_column($queries, 'query'));
            $this->assertStringContainsString('modify `role` varchar(30) not null', $sql);
            $this->assertStringContainsString("add `status_jabatan` varchar(10) not null default 'definitif'", $sql);
        } finally {
            DB::setDefaultConnection($originalConnection);
            Schema::swap($originalSchema);
            DB::purge('role_mysql_compile');
        }
    }
}
