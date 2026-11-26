<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NavbarDashboardLinkTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('roleProvider')]
    public function test_logo_saras_menuju_dashboard_role_dan_bisa_diakses(Role $role, string $status): void
    {
        $user = User::factory()->create(['role' => $role, 'status_jabatan' => $status]);
        $response = $this->actingAs($user)->get(route('profil.edit'))->assertOk();
        $href = $this->logoHref($response->getContent());
        $this->assertSame(url('/'.$user->viewPrefix().'/dashboard'), $href);
        $this->get($href)->assertOk();
    }

    public static function roleProvider(): array
    {
        return BackLinkTest::roleProvider();
    }

    public function test_semua_layout_memiliki_link_logo_saras(): void
    {
        $user = User::factory()->create(['role' => Role::Admin]);
        $this->actingAs($user);
        foreach (File::files(resource_path('views/layouts')) as $file) {
            if ($file->getFilename() === '_flash.blade.php') {
                continue;
            }
            $html = view('layouts.'.str_replace('.blade.php', '', $file->getFilename()))->render();
            $this->assertSame(url('/admin/dashboard'), $this->logoHref($html), $file->getFilename());
        }
    }

    private function logoHref(string $html): string
    {
        $dom = new DOMDocument;
        @$dom->loadHTML($html);
        $xpath = new DOMXPath($dom);
        $links = $xpath->query('//a[@data-dashboard-link]');
        $this->assertCount(1, $links);
        $this->assertCount(1, $xpath->query('//a[@data-dashboard-link]/img'));

        return $links->item(0)->getAttribute('href');
    }
}
