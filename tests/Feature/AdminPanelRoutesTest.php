<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Bidang;
use App\Models\SuratMasuk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelRoutesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $arsiparis;

    protected function setUp(): void
    {
        parent::setUp();

        $bidang = Bidang::create(['nama_bidang' => 'Sekretariat']);

        $this->admin = User::factory()->create([
            'role' => Role::Admin,
            'bidang_id' => $bidang->id,
            'jabatan_lengkap' => 'Administrator',
        ]);

        $this->arsiparis = User::factory()->create([
            'role' => Role::Arsiparis,
            'bidang_id' => $bidang->id,
            'jabatan_lengkap' => 'Arsiparis',
        ]);
    }

    public function test_admin_surat_masuk_page_renders_with_data_without_undefined_variable(): void
    {
        SuratMasuk::create([
            'nomor_surat_asal' => '001/TEST/2026',
            'asal_instansi' => 'Dinas Pendidikan',
            'perihal' => 'Undangan Rapat Koordinasi',
            'tanggal_surat' => '2026-10-20',
            'tanggal_diterima' => '2026-10-21',
            'kategori' => 'undangan',
            'sifat' => 'penting',
            'status' => 'baru',
            'dicatat_oleh' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->get('/admin/surat-masuk');

        $response->assertStatus(200);
        $response->assertViewHas('suratMasuks');
        $response->assertSee('001/TEST/2026');
    }

    public function test_admin_bisa_kelola_user_tetapi_arsiparis_dilarang_403(): void
    {
        // Admin bisa akses
        $response = $this->actingAs($this->admin)->get('/admin/kelola-user');
        $response->assertStatus(200);
        $response->assertViewHas('penggunas');
        $response->assertSee($this->admin->name);

        // Arsiparis dilarang akses
        $this->actingAs($this->arsiparis)->get('/admin/kelola-user')->assertStatus(403);
        $this->actingAs($this->arsiparis)->get('/pengguna')->assertStatus(403);
    }

    public function test_admin_surat_keluar_page_renders_with_data(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/surat-keluar');

        $response->assertStatus(200);
        $response->assertViewHas('suratKeluars');
        $response->assertViewHas('bidangs');
    }

    public function test_admin_undangan_page_renders_with_data(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/undangan');

        $response->assertStatus(200);
        $response->assertViewHas('undangans');
    }

    public function test_admin_log_whatsapp_page_renders_with_data(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/log-whatsapp');

        $response->assertStatus(200);
        $response->assertViewHas('logs');
    }

    public function test_arsiparis_pages_render_successfully(): void
    {
        $this->actingAs($this->arsiparis)->get('/arsiparis/dashboard')->assertStatus(200);
        $this->actingAs($this->arsiparis)->get('/arsiparis/surat-masuk')->assertStatus(200)->assertViewHas('suratMasuks');
        $this->actingAs($this->arsiparis)->get('/arsiparis/surat-keluar')->assertStatus(200)->assertViewHas('suratKeluars');
        $this->actingAs($this->arsiparis)->get('/arsiparis/undangan')->assertStatus(200)->assertViewHas('undangans');
        $this->actingAs($this->arsiparis)->get('/arsiparis/log-whatsapp')->assertStatus(200)->assertViewHas('logs');
        $this->actingAs($this->arsiparis)->get('/arsiparis/profil')->assertStatus(200);
    }
}
