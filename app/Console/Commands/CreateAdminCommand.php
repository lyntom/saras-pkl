<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Enums\StatusUser;
use App\Models\Bidang;
use App\Models\SubBagian;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateAdminCommand extends Command
{
    /**
     * Nama dan signature command console.
     */
    protected $signature = 'make:admin
                            {--name= : Nama lengkap admin}
                            {--email= : Alamat email admin}
                            {--username= : Username admin (default awalan email)}
                            {--password= : Kata sandi admin (minimal 8 karakter)}
                            {--nip= : NIP admin (opsional)}
                            {--no-whatsapp= : Nomor WhatsApp admin (opsional)}';

    /**
     * Alias alternatif untuk command ini.
     *
     * @var array<int, string>
     */
    protected $aliases = ['app:create-admin'];

    /**
     * Deskripsi command console.
     */
    protected $description = 'Buat akun administrator baru untuk produksi';

    /**
     * Eksekusi command console.
     */
    public function handle(): int
    {
        $this->info('=== Pembuatan Akun Administrator SARAS ===');

        $name = (string) ($this->option('name') ?: $this->ask('Nama lengkap admin', 'Administrator'));
        $email = (string) ($this->option('email') ?: $this->ask('Alamat email admin'));
        $username = strtolower(trim((string) ($this->option('username') ?: explode('@', $email)[0])));

        $inputValidator = Validator::make(
            ['name' => $name, 'email' => $email, 'username' => $username],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
                'username' => ['bail', 'required', 'string', 'regex:/^[a-z0-9._-]{3,30}$/D', 'unique:users,username'],
            ],
            [
                'name.required' => 'Nama lengkap wajib diisi.',
                'email.required' => 'Email wajib diisi.',
                'email.email' => 'Format email tidak valid.',
                'email.unique' => 'Email "'.$email.'" sudah terdaftar.',
            ]
        );

        if ($inputValidator->fails()) {
            foreach ($inputValidator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $password = (string) ($this->option('password') ?: $this->secret('Kata sandi admin (minimal 8 karakter)'));

        $passwordValidator = Validator::make(
            ['password' => $password],
            ['password' => ['required', 'string', 'min:8']],
            [
                'password.required' => 'Kata sandi wajib diisi.',
                'password.min' => 'Kata sandi minimal 8 karakter.',
            ]
        );

        if ($passwordValidator->fails()) {
            $this->error($passwordValidator->errors()->first('password'));

            return self::FAILURE;
        }

        $nip = $this->option('nip');
        $noWhatsapp = $this->option('no-whatsapp');

        // Kaitkan ke Sekretariat jika data bidang tersedia
        $sekretariat = Bidang::where('kode_bidang', 'SEK')->first();
        $subUmum = SubBagian::where('nama_sub_bagian', 'Umum dan Kepegawaian')->first();

        $admin = DB::transaction(function () use ($name, $email, $username, $password, $nip, $noWhatsapp, $sekretariat, $subUmum) {
            $admin = User::create([
                'name' => $name,
                'email' => $email,
                'username' => $username,
                'password' => Hash::make($password),
                'role' => Role::Admin,
                'jabatan_lengkap' => 'Administrator',
                'status' => StatusUser::Aktif,
                'nip' => $nip,
                'no_whatsapp' => $noWhatsapp,
                'bidang_id' => $sekretariat?->id,
                'sub_bagian_id' => $subUmum?->id,
                'email_verified_at' => now(),
            ]);

            return $admin;
        });

        $this->info("Akun admin '{$admin->name}' ({$admin->email}) berhasil dibuat.");

        return self::SUCCESS;
    }
}
