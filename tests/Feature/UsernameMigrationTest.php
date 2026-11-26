<?php

namespace Tests\Feature;

use App\Models\Disposisi;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UsernameMigrationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_backfill_huruf_kecil_bentrok_panjang_dan_relasi_arsip(): void
    {
        $prefix = str_repeat('a', 40);
        $emails = ['Budi@example.com', 'budi@example.org', 'budi1@example.com', $prefix.'@example.com', $prefix.'@example.org', 'A+B@example.com'];
        $users = collect($emails)->map(fn ($email) => User::factory()->create(['email' => $email]));
        $node = Disposisi::factory()->create(['kepada_user_id' => $users[0]->id]);
        $password = $users[0]->password;
        $migration = require database_path('migrations/2026_11_24_000002_add_username_to_users_table.php');
        $migration->down();
        $migration->up();

        $usernames = DB::table('users')->whereIn('id', $users->pluck('id'))->orderBy('id')->pluck('username')->all();
        $this->assertSame(['budi', 'budi1', 'budi11', str_repeat('a', 30), str_repeat('a', 29).'1', 'a-b'], $usernames);
        $this->assertSame($password, $users[0]->fresh()->password);
        $this->assertSame($users[0]->id, $node->fresh()->kepadaUser->id);
        $this->assertSame(count($usernames), count(array_unique($usernames)));
    }
}
