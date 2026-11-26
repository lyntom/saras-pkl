<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wa_logs', function (Blueprint $table) {
            $table->enum('jenis_notifikasi', [
                'surat_masuk_baru', 'undangan_baru', 'disposisi_baru', 'reminder_kehadiran', 'reminder_laporan',
            ])->change();
        });
    }

    public function down(): void
    {
        // Pertahankan isi log saat kembali ke jenis notifikasi sebelum undangan mandiri.
        DB::table('wa_logs')->where('jenis_notifikasi', 'undangan_baru')->update(['jenis_notifikasi' => 'surat_masuk_baru']);
        Schema::table('wa_logs', function (Blueprint $table) {
            $table->enum('jenis_notifikasi', [
                'surat_masuk_baru', 'disposisi_baru', 'reminder_kehadiran', 'reminder_laporan',
            ])->change();
        });
    }
};
