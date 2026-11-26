<?php

namespace Tests\Unit;

use App\Enums\Role;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ViewPrefixTest extends TestCase
{
    #[DataProvider('prefixProvider')]
    public function test_view_prefix_ditentukan_role_dan_status(Role $role, string $status, string $expected): void
    {
        $user = new User(['role' => $role, 'status_jabatan' => $status, 'jabatan_lengkap' => 'Plh. Kasubbag Jafung']);
        $this->assertSame($expected, $user->viewPrefix());
        $this->assertTrue(view()->exists($expected.'.dashboard'));
    }

    public static function prefixProvider(): array
    {
        $cases = [];
        $bases = ['admin', 'arsiparis', 'kadis', 'sekre', 'kabid', 'kasubbag', 'staf', 'staf'];
        foreach (Role::cases() as $index => $role) {
            foreach (['definitif', 'plt', 'plh'] as $status) {
                $base = $bases[$index];
                $expected = $role->mendukungStatusJabatan() && $status !== 'definitif' ? "$status-$base" : $base;
                $cases[$role->value.' '.$status] = [$role, $status, $expected];
            }
        }

        return $cases;
    }
}
