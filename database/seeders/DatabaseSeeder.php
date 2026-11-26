<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\StatusUser;
use App\Models\Bidang;
use App\Models\Instruksi;
use App\Models\SubBagian;
use App\Models\User;
use App\Support\JabatanPengguna;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedOrganisasi();
        $this->seedInstruksi();

        // Akun demo hanya dijalankan di environment local atau testing
        if (app()->environment(['local', 'testing'])) {
            $this->seedUsers();
        }
    }

    private function seedOrganisasi(): void
    {
        $bidangs = [
            ['nama_bidang' => 'Sekretariat', 'kode_bidang' => 'SEK'],
            ['nama_bidang' => 'Kawasan Permukiman', 'kode_bidang' => 'KP'],
            ['nama_bidang' => 'Perumahan', 'kode_bidang' => 'PRH'],
            ['nama_bidang' => 'Prasarana, Sarana, dan Utilitas Umum', 'kode_bidang' => 'PSU'],
        ];

        foreach ($bidangs as $b) {
            Bidang::updateOrCreate(['kode_bidang' => $b['kode_bidang']], $b);
        }

        $sekretariat = Bidang::where('kode_bidang', 'SEK')->first();

        $subBagians = [
            ['nama_sub_bagian' => 'Umum dan Kepegawaian', 'bidang_id' => $sekretariat?->id],
            ['nama_sub_bagian' => 'Perencanaan Program dan Keuangan', 'bidang_id' => $sekretariat?->id],
        ];

        foreach ($subBagians as $sb) {
            SubBagian::updateOrCreate(
                ['nama_sub_bagian' => $sb['nama_sub_bagian']],
                $sb,
            );
        }
    }

    private function seedUsers(): void
    {
        $sekretariat = Bidang::where('kode_bidang', 'SEK')->first();
        $kawasan = Bidang::where('kode_bidang', 'KP')->first();
        $subUmum = SubBagian::where('nama_sub_bagian', 'Umum dan Kepegawaian')->first();

        $users = [
            // --- KADIS ---
            [
                'name' => 'Kepala Dinas',
                'email' => 'kadis@disperkim.test',
                'username' => 'kadis',
                'role' => Role::KepalaDinas,
                'jabatan_lengkap' => 'Kepala Dinas',
                'status_jabatan' => 'definitif',
                'bidang_id' => null,
                'sub_bagian_id' => null,
            ],
            [
                'name' => 'Plt. Kepala Dinas',
                'email' => 'plt.kadis@disperkim.test',
                'username' => 'plt-kadis',
                'role' => Role::KepalaDinas,
                'jabatan_lengkap' => 'Plt. Kepala Dinas',
                'status_jabatan' => 'plt',
                'bidang_id' => null,
                'sub_bagian_id' => null,
            ],
            [
                'name' => 'Plh. Kepala Dinas',
                'email' => 'plh.kadis@disperkim.test',
                'username' => 'plh-kadis',
                'role' => Role::KepalaDinas,
                'jabatan_lengkap' => 'Plh. Kepala Dinas',
                'status_jabatan' => 'plh',
                'bidang_id' => null,
                'sub_bagian_id' => null,
            ],

            // --- SEKRETARIS ---
            [
                'name' => 'Sekretaris',
                'email' => 'sekretaris@disperkim.test',
                'username' => 'sekre',
                'role' => Role::Sekretaris,
                'jabatan_lengkap' => 'Sekretaris',
                'status_jabatan' => 'definitif',
                'bidang_id' => $sekretariat?->id,
                'sub_bagian_id' => null,
            ],
            [
                'name' => 'Plt. Sekretaris',
                'email' => 'plt.sekretaris@disperkim.test',
                'username' => 'plt-sekre',
                'role' => Role::Sekretaris,
                'jabatan_lengkap' => 'Plt. Sekretaris',
                'status_jabatan' => 'plt',
                'bidang_id' => $sekretariat?->id,
                'sub_bagian_id' => null,
            ],
            [
                'name' => 'Plh. Sekretaris',
                'email' => 'plh.sekretaris@disperkim.test',
                'username' => 'plh-sekre',
                'role' => Role::Sekretaris,
                'jabatan_lengkap' => 'Plh. Sekretaris',
                'status_jabatan' => 'plh',
                'bidang_id' => $sekretariat?->id,
                'sub_bagian_id' => null,
            ],

            // --- KEPALA BIDANG ---
            [
                'name' => 'Kepala Bidang',
                'email' => 'kabid@disperkim.test',
                'username' => 'kabid',
                'role' => Role::KepalaBidang,
                'jabatan_lengkap' => 'Kepala Bidang',
                'status_jabatan' => 'definitif',
                'bidang_id' => $kawasan?->id,
                'sub_bagian_id' => null,
            ],
            [
                'name' => 'Plt. Kepala Bidang',
                'email' => 'plt.kabid@disperkim.test',
                'username' => 'plt-kabid',
                'role' => Role::KepalaBidang,
                'jabatan_lengkap' => 'Plt. Kepala Bidang',
                'status_jabatan' => 'plt',
                'bidang_id' => $kawasan?->id,
                'sub_bagian_id' => null,
            ],
            [
                'name' => 'Plh. Kepala Bidang',
                'email' => 'plh.kabid@disperkim.test',
                'username' => 'plh-kabid',
                'role' => Role::KepalaBidang,
                'jabatan_lengkap' => 'Plh. Kepala Bidang',
                'status_jabatan' => 'plh',
                'bidang_id' => $kawasan?->id,
                'sub_bagian_id' => null,
            ],

            // --- KEPALA SUB BAGIAN ---
            [
                'name' => 'Kepala Sub Bagian',
                'email' => 'kasubbag@disperkim.test',
                'username' => 'kasubbag',
                'role' => Role::KepalaSubBagian,
                'jabatan_lengkap' => 'Kepala Sub Bagian',
                'status_jabatan' => 'definitif',
                'bidang_id' => $sekretariat?->id,
                'sub_bagian_id' => $subUmum?->id,
            ],
            [
                'name' => 'Plt. Kepala Sub Bagian',
                'email' => 'plt.kasubbag@disperkim.test',
                'username' => 'plt-kasubbag',
                'role' => Role::KepalaSubBagian,
                'jabatan_lengkap' => 'Plt. Kepala Sub Bagian',
                'status_jabatan' => 'plt',
                'bidang_id' => $sekretariat?->id,
                'sub_bagian_id' => $subUmum?->id,
            ],
            [
                'name' => 'Plh. Kepala Sub Bagian',
                'email' => 'plh.kasubbag@disperkim.test',
                'username' => 'plh-kasubbag',
                'role' => Role::KepalaSubBagian,
                'jabatan_lengkap' => 'Plh. Kepala Sub Bagian',
                'status_jabatan' => 'plh',
                'bidang_id' => $sekretariat?->id,
                'sub_bagian_id' => $subUmum?->id,
            ],

            // --- PELAKSANA: satu Jafung dan satu Staf ---
            [
                'name' => 'Jabatan Fungsional',
                'email' => 'jafung@disperkim.test',
                'username' => 'jafung',
                'role' => Role::Jafung,
                'jabatan_lengkap' => 'Jabatan Fungsional',
                'status_jabatan' => 'definitif',
                'bidang_id' => $kawasan?->id,
                'sub_bagian_id' => null,
            ],
            [
                'name' => 'Staf',
                'email' => 'staf@disperkim.test',
                'username' => 'staf',
                'role' => Role::Staf,
                'jabatan_lengkap' => 'Staf',
                'status_jabatan' => 'definitif',
                'bidang_id' => $sekretariat?->id,
                'sub_bagian_id' => $subUmum?->id,
            ],

            // --- ADMIN ---
            [
                'name' => 'Administrator',
                'email' => 'admin@disperkim.test',
                'username' => 'admin',
                'role' => Role::Admin,
                'jabatan_lengkap' => 'Administrator',
                'status_jabatan' => 'definitif',
                'bidang_id' => $sekretariat?->id,
                'sub_bagian_id' => $subUmum?->id,
            ],

            // --- ARSIPARIS ---
            [
                'name' => 'Arsiparis',
                'email' => 'arsiparis@disperkim.test',
                'username' => 'arsiparis',
                'role' => Role::Arsiparis,
                'jabatan_lengkap' => 'Arsiparis',
                'status_jabatan' => 'definitif',
                'bidang_id' => $sekretariat?->id,
                'sub_bagian_id' => $subUmum?->id,
            ],
        ];

        // 15 akun demo utama ditambah satu contoh Jafung.
        foreach ($users as $data) {
            $data['jabatan_lengkap'] = JabatanPengguna::buat(
                $data['role'], $data['status_jabatan'],
                Bidang::find($data['bidang_id'])?->nama_bidang,
                SubBagian::find($data['sub_bagian_id'])?->nama_sub_bagian,
            );
            User::updateOrCreate(
                ['email' => $data['email']],
                array_merge($data, [
                    'password' => Hash::make('password'),
                    'status' => StatusUser::Aktif,
                    'no_whatsapp' => '08123456789',
                    'email_verified_at' => now(),
                    'wajib_ganti_sandi' => false,
                ]),
            );
        }
    }

    private function seedInstruksi(): void
    {
        $instruksis = [
            'Tindak Lanjuti',
            'Hadiri/Wakili',
            'Pelajari & Siapkan Bahan',
            'Koordinasikan',
            'Bicarakan Dengan Saya',
            'Arsipkan',
        ];

        foreach ($instruksis as $nama) {
            Instruksi::updateOrCreate(
                ['nama_instruksi' => $nama],
                ['aktif' => true],
            );
        }
    }
}
