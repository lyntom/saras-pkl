<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambah kolom profil & organisasi ke tabel users bawaan skeleton.
     * Sengaja lewat migration terpisah supaya migration inti (0001_01_01_000000)
     * tetap utuh. Catatan: tidak pakai ->after() karena itu fitur MySQL-only
     * dan test berjalan di SQLite in-memory.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nip', 30)->nullable();
            $table->string('no_whatsapp', 20)->nullable();
            $table->string('foto_profil')->nullable();
            $table->enum('role', ['admin', 'arsiparis', 'kepala_dinas', 'sekretaris', 'kepala_bidang', 'staf_teknis']);
            $table->string('jabatan_lengkap', 150)->nullable();
            $table->foreignId('bidang_id')->nullable()->constrained('bidangs')->nullOnDelete();
            $table->foreignId('sub_bagian_id')->nullable()->constrained('sub_bagians')->nullOnDelete();
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Drop foreign key dulu sebelum drop kolomnya.
            $table->dropForeign(['bidang_id']);
            $table->dropForeign(['sub_bagian_id']);
            $table->dropColumn([
                'nip', 'no_whatsapp', 'foto_profil', 'role',
                'jabatan_lengkap', 'bidang_id', 'sub_bagian_id', 'status',
            ]);
        });
    }
};
