<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Route uji khusus test: hanya boleh diakses arsiparis.
        Route::middleware(['web', 'auth', 'role:arsiparis'])
            ->get('/_test/hanya-arsiparis', fn () => 'ok');
    }

    public function test_role_sesuai_boleh_akses(): void
    {
        $user = User::factory()->create(['role' => Role::Arsiparis]);

        $this->actingAs($user)->get('/_test/hanya-arsiparis')->assertOk()->assertSee('ok');
    }

    public function test_role_tidak_sesuai_ditolak_403(): void
    {
        $user = User::factory()->create(['role' => Role::Staf]);

        $this->actingAs($user)->get('/_test/hanya-arsiparis')->assertForbidden();
    }
}
