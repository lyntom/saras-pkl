<?php

namespace Tests\Unit;

use App\Enums\Role;
use PHPUnit\Framework\TestCase;

class RoleTest extends TestCase
{
    public function test_delapan_role_memiliki_label_dan_pelaksana_yang_tepat(): void
    {
        $this->assertSame(['admin', 'arsiparis', 'kepala_dinas', 'sekretaris', 'kepala_bidang', 'kepala_sub_bagian', 'jafung', 'staf'], array_column(Role::cases(), 'value'));

        foreach (Role::cases() as $role) {
            $this->assertNotSame('', $role->label());
            $this->assertSame(in_array($role, [Role::Jafung, Role::Staf], true), $role->isPelaksana());
        }
    }

    public function test_rantai_disposisi_berjenjang(): void
    {
        $this->assertSame([Role::Sekretaris], Role::KepalaDinas->teruskanKe());
        $this->assertSame([Role::KepalaBidang, Role::KepalaSubBagian], Role::Sekretaris->teruskanKe());
        $this->assertSame([Role::Jafung, Role::Staf], Role::KepalaBidang->teruskanKe());
        $this->assertSame([Role::Jafung, Role::Staf], Role::KepalaSubBagian->teruskanKe());

        foreach ([Role::Admin, Role::Arsiparis, Role::Jafung, Role::Staf] as $role) {
            $this->assertFalse($role->bisaMeneruskan());
        }
    }
}
