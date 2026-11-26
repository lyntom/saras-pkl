<?php

namespace Tests\Feature;

use App\Console\Commands\ResetAdminPasswordCommand;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Console\OutputStyle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\TestCase;

class ResetAdminPasswordCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_memulihkan_admin_dan_mencabut_sesi(): void
    {
        $admin = User::factory()->create(['role' => Role::Admin, 'username' => 'admin-pulih', 'password' => 'sandi-lama-123']);
        $lain = User::factory()->create();
        $token = $admin->remember_token;
        foreach (['admin-1' => $admin, 'admin-2' => $admin, 'lain' => $lain] as $id => $user) {
            DB::table('sessions')->insert(['id' => $id, 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        }
        $this->artisan('reset:admin-password', ['username' => 'ADMIN-PULIH'])
            ->expectsQuestion('Kata sandi baru Admin', 'sandi-pulih-456')
            ->expectsQuestion('Konfirmasi kata sandi baru Admin', 'sandi-pulih-456')
            ->expectsOutputToContain('Sesi lama dicabut')->assertSuccessful();
        $this->assertTrue(Hash::check('sandi-pulih-456', $admin->fresh()->password));
        $this->assertFalse(Hash::check('sandi-lama-123', $admin->fresh()->password));
        $this->assertNotSame($token, $admin->fresh()->remember_token);
        $this->assertTrue($admin->fresh()->wajib_ganti_sandi);
        $this->assertDatabaseMissing('sessions', ['user_id' => $admin->id]);
        $this->assertDatabaseHas('sessions', ['id' => 'lain']);
        $this->post('/login', ['username' => $admin->username, 'password' => 'sandi-pulih-456'])
            ->assertRedirect(route('profil.password.edit'));
    }

    public static function sandiSalahProvider(): array
    {
        return [
            'kosong' => ['', ''],
            'pendek' => ['abc', 'abc'],
            'konfirmasi berbeda' => ['sandi-baru-123', 'berbeda-456'],
        ];
    }

    #[DataProvider('sandiSalahProvider')]
    public function test_validasi_gagal_tidak_mengubah_sandi_atau_sesi(string $sandi, string $konfirmasi): void
    {
        $admin = User::factory()->create(['role' => Role::Admin]);
        $hash = $admin->password;
        DB::table('sessions')->insert(['id' => 'admin', 'user_id' => $admin->id, 'payload' => '', 'last_activity' => time()]);
        $this->artisan('reset:admin-password', ['username' => $admin->username])
            ->expectsQuestion('Kata sandi baru Admin', $sandi)
            ->expectsQuestion('Konfirmasi kata sandi baru Admin', $konfirmasi)->assertFailed();
        $this->assertSame($hash, $admin->fresh()->password);
        $this->assertFalse($admin->fresh()->wajib_ganti_sandi);
        $this->assertDatabaseHas('sessions', ['id' => 'admin']);
    }

    public function test_command_hanya_menerima_username_admin_yang_ada(): void
    {
        $staf = User::factory()->create();
        foreach ([$staf->username, 'tidak-ada'] as $username) {
            $this->artisan('reset:admin-password', ['username' => $username])->assertFailed()
                ->expectsOutputToContain('tidak ditemukan sebagai akun Admin');
        }
    }

    public function test_mode_noninteraktif_ditolak(): void
    {
        $admin = User::factory()->create(['role' => Role::Admin]);
        $this->artisan('reset:admin-password', ['username' => $admin->username, '--no-interaction' => true])
            ->expectsOutputToContain('secara interaktif')->assertFailed();
    }

    public function test_command_mengikuti_password_defaults_yang_dikonfigurasi(): void
    {
        $admin = User::factory()->create(['role' => Role::Admin]);
        $hash = $admin->password;
        $policy = Password::$defaultCallback;
        Password::defaults(fn () => Password::min(16)->mixedCase()->numbers()->symbols());
        try {
            $this->artisan('reset:admin-password', ['username' => $admin->username])
                ->expectsQuestion('Kata sandi baru Admin', 'delapan-karakter')
                ->expectsQuestion('Konfirmasi kata sandi baru Admin', 'delapan-karakter')->assertFailed();
        } finally {
            Password::$defaultCallback = $policy;
        }
        $this->assertSame($hash, $admin->fresh()->password);
    }

    public function test_dua_prompt_tersembunyi_tidak_memiliki_fallback_yang_menampilkan_sandi(): void
    {
        $admin = User::factory()->create(['role' => Role::Admin]);
        $command = $this->app->make(ResetAdminPasswordCommand::class);
        $input = new ArrayInput(['username' => $admin->username], $command->getDefinition());
        $buffer = new BufferedOutput;
        $output = Mockery::mock(OutputStyle::class.'[askQuestion]', [$input, $buffer]);
        $output->shouldReceive('askQuestion')->twice()->withArgs(fn ($question) => $question->isHidden() && ! $question->isHiddenFallback())
            ->andReturn('sandi-tersembunyi-123');
        $command->setInput($input);
        $command->setOutput($output);
        $this->assertSame(Command::SUCCESS, $command->handle());
        $this->assertStringNotContainsString('sandi-tersembunyi-123', $buffer->fetch());
    }

    public function test_kegagalan_pencabutan_sesi_membatalkan_pemulihan_console(): void
    {
        $admin = User::factory()->create(['role' => Role::Admin]);
        $hash = $admin->password;
        $token = $admin->remember_token;
        DB::table('sessions')->insert(['id' => 'admin', 'user_id' => $admin->id, 'payload' => '', 'last_activity' => time()]);
        config(['session.table' => 'sessions_tidak_ada']);
        $this->artisan('reset:admin-password', ['username' => $admin->username])
            ->expectsQuestion('Kata sandi baru Admin', 'sandi-baru-123')
            ->expectsQuestion('Konfirmasi kata sandi baru Admin', 'sandi-baru-123')
            ->expectsOutputToContain('Reset gagal')->assertFailed();
        $this->assertSame($hash, $admin->fresh()->password);
        $this->assertSame($token, $admin->fresh()->remember_token);
        $this->assertFalse($admin->fresh()->wajib_ganti_sandi);
        $this->assertDatabaseHas('sessions', ['id' => 'admin']);
    }
}
