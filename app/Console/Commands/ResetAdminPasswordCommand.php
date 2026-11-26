<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use App\Services\ResetKataSandi;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Throwable;

class ResetAdminPasswordCommand extends Command
{
    protected $signature = 'reset:admin-password {username : Username akun Admin}';

    protected $description = 'Pulihkan kata sandi Admin melalui prompt tersembunyi dan cabut sesi lama';

    public function handle(): int
    {
        $username = strtolower(trim((string) $this->argument('username')));
        $target = User::where('username', $username)->where('role', Role::Admin)->first();
        if (! $target) {
            $this->error('Username tersebut tidak ditemukan sebagai akun Admin.');

            return self::FAILURE;
        }
        if (! $this->input->isInteractive()) {
            $this->error('Jalankan perintah secara interaktif agar kata sandi dapat dimasukkan secara tersembunyi.');

            return self::FAILURE;
        }
        $password = (string) $this->secret('Kata sandi baru Admin', false);
        $confirmation = (string) $this->secret('Konfirmasi kata sandi baru Admin', false);
        $validator = Validator::make([
            'password' => $password, 'password_confirmation' => $confirmation,
        ], ['password' => ['required', 'confirmed', Password::defaults()]], [], ['password' => 'kata sandi baru Admin']);
        if ($validator->fails()) {
            $this->error($validator->errors()->first('password'));

            return self::FAILURE;
        }
        try {
            app(ResetKataSandi::class)->reset($target, $password, null);
        } catch (Throwable $e) {
            // Jangan tulis kata sandi atau payload input ke log maupun output.
            Log::error('Pemulihan kata sandi Admin gagal.', ['target_id' => $target->id, 'exception_type' => $e::class]);
            $this->error('Reset gagal. Periksa database; perubahan tidak disimpan.');

            return self::FAILURE;
        }
        $this->info("Kata sandi Admin '{$username}' berhasil direset. Sesi lama dicabut; ganti sandi melalui Profil setelah login.");

        return self::SUCCESS;
    }
}
