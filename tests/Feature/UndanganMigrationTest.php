<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Undangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UndanganMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_data_lama_tetap_null_dan_kolom_dapat_dirollback(): void
    {
        $migration = require database_path('migrations/2026_11_26_000001_add_diteruskan_ke_to_undangans_table.php');
        $migration->down();
        $undangan = Undangan::factory()->create();
        $sebelum = DB::table('undangans')->find($undangan->id);

        $migration->up();

        $sesudah = DB::table('undangans')->find($undangan->id);
        $this->assertNull($sesudah->diteruskan_ke);
        unset($sesudah->diteruskan_ke);
        $this->assertEquals($sebelum, $sesudah);

        $migration->down();
        $this->assertFalse(Schema::hasColumn('undangans', 'diteruskan_ke'));
        $migration->up();
    }

    public function test_penghapusan_kadis_mengosongkan_tujuan_tanpa_menghapus_undangan(): void
    {
        $kadis = User::factory()->create(['role' => Role::KepalaDinas]);
        $undangan = Undangan::factory()->create(['diteruskan_ke' => $kadis->id]);
        $this->assertTrue($undangan->diteruskanKe->is($kadis));

        $kadis->delete();

        $this->assertDatabaseHas('undangans', ['id' => $undangan->id, 'diteruskan_ke' => null]);
    }
}
