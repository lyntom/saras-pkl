<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Riwayat log pengiriman WhatsApp (PRD Modul 4.7). */
    public function up(): void
    {
        Schema::create('wa_logs', function (Blueprint $table) {
            $table->id();
            // nullable: reminder bisa ditujukan ke nomor yang tidak terikat akun user tertentu.
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nomor_tujuan', 20);
            $table->text('isi_pesan');
            $table->enum('jenis_notifikasi', [
                'surat_masuk_baru', 'disposisi_baru', 'reminder_kehadiran', 'reminder_laporan',
            ]);
            $table->enum('status_kirim', ['berhasil', 'gagal']);
            $table->dateTime('waktu_kirim');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wa_logs');
    }
};
