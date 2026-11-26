<?php

namespace Tests\Feature;

use App\Enums\StatusDisposisi;
use App\Enums\StatusSurat;
use App\Models\Disposisi;
use App\Models\LaporanDisposisi;
use App\Models\SuratMasuk;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardCardRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_users_dashboard_card_links(): void
    {
        $this->seed(DatabaseSeeder::class);

        $kadis = User::where('email', 'kadis@disperkim.test')->first();
        $arsiparis = User::where('email', 'arsiparis@disperkim.test')->first();
        $sekretaris = User::where('email', 'sekretaris@disperkim.test')->first();
        $kabid = User::where('email', 'kabid@disperkim.test')->first();
        $kasubbag = User::where('email', 'kasubbag@disperkim.test')->first();
        $staf = User::where('email', 'staf@disperkim.test')->first();

        // Buat data surat masuk dan rantai disposisi agar card dan daftar terisi
        $suratBaru = SuratMasuk::factory()->create([
            'dicatat_oleh' => $arsiparis->id,
            'diteruskan_ke' => $kadis->id,
            'status' => StatusSurat::Baru,
        ]);

        $suratProses = SuratMasuk::factory()->create([
            'dicatat_oleh' => $arsiparis->id,
            'diteruskan_ke' => $kadis->id,
            'status' => StatusSurat::Proses,
        ]);

        $dispAwal = Disposisi::factory()->create([
            'surat_masuk_id' => $suratProses->id,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $sekretaris->id,
            'status' => StatusDisposisi::Ditindaklanjuti,
        ]);

        $dispKabid = Disposisi::factory()->create([
            'surat_masuk_id' => $suratProses->id,
            'parent_id' => $dispAwal->id,
            'dari_user_id' => $sekretaris->id,
            'kepada_user_id' => $kabid->id,
            'status' => StatusDisposisi::Ditindaklanjuti,
        ]);

        $dispKasubbag = Disposisi::factory()->create([
            'surat_masuk_id' => $suratProses->id,
            'parent_id' => $dispKabid->id,
            'dari_user_id' => $kabid->id,
            'kepada_user_id' => $kasubbag->id,
            'status' => StatusDisposisi::Ditindaklanjuti,
        ]);

        $dispStaf = Disposisi::factory()->create([
            'surat_masuk_id' => $suratProses->id,
            'parent_id' => $dispKasubbag->id,
            'dari_user_id' => $kasubbag->id,
            'kepada_user_id' => $staf->id,
            'status' => StatusDisposisi::Diteruskan,
        ]);

        // Disposisi selesai + laporan
        $suratSelesai = SuratMasuk::factory()->create([
            'dicatat_oleh' => $arsiparis->id,
            'diteruskan_ke' => $kadis->id,
            'status' => StatusSurat::Selesai,
        ]);

        $dispSelesaiRoot = Disposisi::factory()->create([
            'surat_masuk_id' => $suratSelesai->id,
            'dari_user_id' => $kadis->id,
            'kepada_user_id' => $sekretaris->id,
            'status' => StatusDisposisi::Selesai,
        ]);

        $laporan = LaporanDisposisi::factory()->create([
            'disposisi_id' => $dispSelesaiRoot->id,
            'dilaporkan_oleh' => $sekretaris->id,
            'uraian_hasil' => 'Tugas telah selesai dikerjakan.',
        ]);

        $users = User::all();
        $failures = [];

        foreach ($users as $user) {
            $response = $this->actingAs($user)->get('/dashboard');

            // Follow redirect if /dashboard redirects to role prefix
            if ($response->isRedirect()) {
                $response = $this->followRedirects($response);
            }

            $this->assertEquals(200, $response->status(), "Dashboard for user {$user->email} returned status {$response->status()}");

            $html = $response->getContent();

            // Parse HTML to find card links
            libxml_use_internal_errors(true);
            $dom = new DOMDocument;
            $dom->loadHTML($html);
            $xpath = new DOMXPath($dom);

            // Cari semua elemen <a> di dalam kartu / grid statistik, atau semua <a> di halaman dashboard
            // Khususnya kita periksa link yang ada di dashboard
            $nodes = $xpath->query('//a[@href]');
            $testedUrls = [];

            foreach ($nodes as $node) {
                $href = $node->getAttribute('href');

                // Lewati logout, javascript, anchor, external link
                if (empty($href) || str_starts_with($href, '#') || str_starts_with($href, 'javascript:') || str_contains($href, 'logout')) {
                    continue;
                }

                // Normalisasi URL lokal
                $path = parse_url($href, PHP_URL_PATH);
                $query = parse_url($href, PHP_URL_QUERY);
                $fullUrl = $path.($query ? '?'.$query : '');

                if (in_array($fullUrl, $testedUrls, true)) {
                    continue;
                }
                $testedUrls[] = $fullUrl;

                $cardResponse = $this->actingAs($user)->get($fullUrl);
                if ($cardResponse->isRedirect()) {
                    $cardResponse = $this->followRedirects($cardResponse);
                }
                $status = $cardResponse->status();

                // Catat jika ada status >= 400
                if ($status >= 400) {
                    $failures[] = [
                        'user' => $user->email,
                        'role' => $user->role->value,
                        'jabatan' => $user->jabatan_lengkap,
                        'href' => $fullUrl,
                        'status' => $status,
                    ];
                }
            }
        }

        $this->assertEmpty(
            $failures,
            'Terdapat link card dashboard yang menghasilkan status >= 400: '.json_encode($failures, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
    }
}
