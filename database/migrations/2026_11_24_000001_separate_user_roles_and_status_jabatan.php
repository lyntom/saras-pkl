<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Laravel mengubah ENUM MySQL atau membangun ulang CHECK enum SQLite.
        // Kolom diperluas sebelum data lama dipetakan ke nilai role baru.
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 30)->change();
            $table->string('status_jabatan', 10)->default('definitif');
        });

        DB::table('users')->orderBy('id')->chunkById(200, function ($users) {
            foreach ($users as $user) {
                $jabatan = strtolower(trim((string) $user->jabatan_lengkap));
                $jabatan = trim((string) preg_replace('/\s+/', ' ', str_replace('.', ' ', $jabatan)));
                $role = $user->role;

                if ($role === 'kepala_bidang' && (str_contains($jabatan, 'sub bagian') || str_contains($jabatan, 'subbag'))) {
                    $role = 'kepala_sub_bagian';
                } elseif ($role === 'staf_teknis') {
                    $role = str_contains($jabatan, 'jafung') || str_contains($jabatan, 'fungsional') ? 'jafung' : 'staf';
                }

                $statusJabatan = 'definitif';
                if (preg_match('/^(plt|plh)\b/', $jabatan, $matches)) {
                    $statusJabatan = $matches[1];
                }

                DB::table('users')->where('id', $user->id)->update([
                    'role' => $role,
                    'status_jabatan' => $statusJabatan,
                ]);
            }
        });
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'kepala_sub_bagian')->update(['role' => 'kepala_bidang']);
        DB::table('users')->whereIn('role', ['jafung', 'staf'])->update(['role' => 'staf_teknis']);

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'arsiparis', 'kepala_dinas', 'sekretaris', 'kepala_bidang', 'staf_teknis'])->change();
            $table->dropColumn('status_jabatan');
        });
    }
};
