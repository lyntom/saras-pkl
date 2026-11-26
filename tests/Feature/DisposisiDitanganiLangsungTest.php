<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\SifatSurat;
use App\Enums\StatusDisposisi;
use App\Enums\StatusSurat;
use App\Jobs\KirimNotifikasiWa;
use App\Models\Disposisi;
use App\Models\Instruksi;
use App\Models\LaporanDisposisi;
use App\Models\SuratMasuk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DisposisiDitanganiLangsungTest extends TestCase
{
    use RefreshDatabase;

    public static function statusKadisProvider(): array
    {
        return [
            'kadis' => ['definitif'],
            'plt kadis' => ['plt'],
            'plh kadis' => ['plh'],
        ];
    }

    public static function roleSelainKadisProvider(): array
    {
        return [
            'sekretaris' => [Role::Sekretaris],
            'kepala bidang' => [Role::KepalaBidang],
            'kepala sub bagian' => [Role::KepalaSubBagian],
        ];
    }

    #[DataProvider('statusKadisProvider')]
    public function test_kadis_dan_variannya_melihat_dan_bisa_memilih_saya_sendiri(string $statusJabatan): void
    {
        Bus::fake();
        $kadis = User::factory()->create([
            'role' => Role::KepalaDinas,
            'status_jabatan' => $statusJabatan,
        ]);
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);
        $instruksi = Instruksi::factory()->create();

        $this->actingAs($kadis)
            ->get(route('disposisi.create', $surat))
            ->assertOk()
            ->assertSee('Saya sendiri (menangani langsung)')
            ->assertSee('saling meniadakan.');

        $this->post(route('disposisi.store', $surat), [
            'sifat_surat' => SifatSurat::Penting->value,
            'kepada_user_id' => $kadis->id,
            'instruksi' => [$instruksi->id],
        ])->assertSessionHasNoErrors()->assertRedirect(route('surat-masuk.disposisi', $surat));

        $this->assertDatabaseHas('disposisis', [
            'surat_masuk_id' => $surat->id,
            'parent_id' => null,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $kadis->id,
            'status' => StatusDisposisi::Diteruskan->value,
        ]);
    }

    #[DataProvider('roleSelainKadisProvider')]
    public function test_role_lain_tidak_bisa_melihat_atau_membuat_disposisi_awal_ke_diri_sendiri(Role $role): void
    {
        Bus::fake();
        $user = User::factory()->create(['role' => $role]);
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $user->id]);
        $instruksi = Instruksi::factory()->create();

        $this->actingAs($user)
            ->get(route('disposisi.create', $surat))
            ->assertForbidden()
            ->assertDontSee('Saya sendiri (menangani langsung)');

        $this->post(route('disposisi.store', $surat), [
            'sifat_surat' => SifatSurat::Biasa->value,
            'kepada_user_id' => $user->id,
            'instruksi' => [$instruksi->id],
        ])->assertForbidden();

        $this->assertDatabaseCount('disposisis', 0);
        Bus::assertNotDispatched(KirimNotifikasiWa::class);
    }

    public function test_node_self_assign_tidak_bisa_diteruskan_dan_tidak_mengirim_wa(): void
    {
        Bus::fake();
        $kadis = User::factory()->create(['role' => Role::KepalaDinas]);
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);
        $instruksi = Instruksi::factory()->create();

        $this->actingAs($kadis)->post(route('disposisi.store', $surat), [
            'sifat_surat' => SifatSurat::Biasa->value,
            'kepada_user_id' => $kadis->id,
            'instruksi' => [$instruksi->id],
            'wajib_dihadiri' => '1',
        ])->assertSessionHasNoErrors();

        $node = $surat->disposisiAwal()->sole();
        $this->assertTrue($node->ditanganiLangsung());
        $this->assertTrue($node->wajib_dihadiri);
        $this->assertFalse($kadis->can('teruskan', $node));
        Bus::assertNotDispatched(KirimNotifikasiWa::class);

        $this->get(route('disposisi.teruskan.create', $node))->assertForbidden();
        $this->post(route('disposisi.teruskan.store', $node), [
            'kepada_user_id' => $kadis->id,
            'instruksi' => [$instruksi->id],
        ])->assertForbidden();
        $this->assertDatabaseCount('disposisis', 1);

        $sekretaris = User::factory()->create(['role' => Role::Sekretaris]);
        $nodeIlegal = Disposisi::factory()->create([
            'dari_user_id' => $sekretaris->id,
            'kepada_user_id' => $sekretaris->id,
        ]);
        $this->actingAs($sekretaris);
        $this->assertFalse($sekretaris->can('teruskan', $nodeIlegal));
        $this->post(route('disposisi.teruskan.store', $nodeIlegal), [
            'kepada_user_id' => $kadis->id,
            'instruksi' => [$instruksi->id],
        ])->assertForbidden();
    }

    public function test_kadis_bisa_mengisi_laporan_self_assign_lalu_node_dan_surat_selesai(): void
    {
        $kadis = User::factory()->create(['role' => Role::KepalaDinas]);
        $surat = SuratMasuk::factory()->create([
            'diteruskan_ke' => $kadis->id,
            'status' => StatusSurat::Proses,
        ]);
        $node = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $kadis->id,
        ]);

        $this->actingAs($kadis)
            ->get(route('laporan.create', $node))
            ->assertOk();

        $this->post(route('laporan.store', $node), [
            'uraian_hasil' => 'Surat telah saya tangani langsung.',
        ])->assertSessionHasNoErrors()
            ->assertRedirect(route('surat-masuk.disposisi', $surat));

        $this->assertDatabaseHas('laporan_disposisis', [
            'disposisi_id' => $node->id,
            'dilaporkan_oleh' => $kadis->id,
            'uraian_hasil' => 'Surat telah saya tangani langsung.',
        ]);
        $this->assertDatabaseCount('laporan_disposisis', 1);
        $this->assertSame(StatusDisposisi::Selesai, $node->fresh()->status);
        $this->assertSame(StatusSurat::Selesai, $surat->fresh()->status);
    }

    public function test_kadis_tidak_bisa_mengisi_laporan_node_milik_orang_lain(): void
    {
        $kadis = User::factory()->create(['role' => Role::KepalaDinas]);
        $sekretaris = User::factory()->create(['role' => Role::Sekretaris]);
        $nodeUntukOrangLain = Disposisi::factory()->create([
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $sekretaris->id,
        ]);
        $nodeDariOrangLain = Disposisi::factory()->create([
            'dari_user_id' => $sekretaris->id,
            'kepada_user_id' => $kadis->id,
        ]);

        $this->actingAs($kadis);

        foreach ([$nodeUntukOrangLain, $nodeDariOrangLain] as $node) {
            $this->assertFalse($kadis->can('lapor', $node));
            $this->get(route('laporan.create', $node))->assertForbidden();
            $this->post(route('laporan.store', $node), [
                'uraian_hasil' => 'Bukan tugas Kadis sendiri.',
            ])->assertForbidden();
        }

        $this->assertDatabaseCount('laporan_disposisis', 0);
    }

    #[DataProvider('statusKadisProvider')]
    public function test_halaman_dan_dashboard_kadis_menampilkan_tugas_self_assign(string $statusJabatan): void
    {
        $kadis = User::factory()->create([
            'role' => Role::KepalaDinas,
            'status_jabatan' => $statusJabatan,
        ]);
        $node = Disposisi::factory()->create([
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $kadis->id,
            'wajib_dihadiri' => true,
        ]);

        $this->actingAs($kadis)
            ->get(route('disposisi.index'))
            ->assertOk()
            ->assertSee('Tugas Saya')
            ->assertSee('Ditangani langsung oleh Kadis')
            ->assertSee('Wajib dihadiri')
            ->assertSee('Isi Laporan');

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('statistik', fn (array $statistik) => $statistik['total'] === 1)
            ->assertSee('Tugas Saya')
            ->assertSee('Ditangani langsung oleh Kadis')
            ->assertSee('Wajib dihadiri')
            ->assertSee('Isi Laporan');

        $this->assertTrue($kadis->can('lapor', $node));
    }

    public function test_pohon_dan_lembar_cetak_menandai_penanganan_langsung_beserta_laporan(): void
    {
        $kadis = User::factory()->create(['role' => Role::KepalaDinas]);
        $surat = SuratMasuk::factory()->create(['diteruskan_ke' => $kadis->id]);
        $node = Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $kadis->id,
            'status' => StatusDisposisi::Selesai,
        ]);
        LaporanDisposisi::factory()->create([
            'disposisi_id' => $node->id,
            'dilaporkan_oleh' => $kadis->id,
            'uraian_hasil' => 'Penanganan langsung telah selesai.',
        ]);

        $this->actingAs($kadis)
            ->get(route('surat-masuk.disposisi', $surat))
            ->assertOk()
            ->assertSee('Ditangani langsung oleh Kadis')
            ->assertSee('Penanganan langsung telah selesai.');

        $node->load([
            'suratMasuk.dicatatOleh',
            'dariUser.bidang',
            'kepadaUser.bidang',
            'instruksis',
            'laporan.dilaporkanOleh',
        ]);
        $html = view('cetak.disposisi', ['disposisi' => $node])->render();

        $this->assertStringContainsString('Ditangani langsung oleh Kadis', $html);
        $this->assertStringContainsString('Penanganan langsung telah selesai.', $html);
    }
}
