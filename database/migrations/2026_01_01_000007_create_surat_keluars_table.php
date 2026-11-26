<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_keluars', function (Blueprint $table) {
            $table->id();
            // unique: hasil generator penomoran, anti-duplikat.
            // Format: klasifikasi/urut/{kode_bidang}-DISPERKIM/bulan-romawi/tahun (mis. 005/123/KP-DISPERKIM/IX/2026).
            $table->string('nomor_surat', 100)->unique();
            $table->date('tanggal_surat');
            $table->string('instansi_tujuan', 150);
            $table->text('perihal');
            // Bidang pembuat juga jadi sumber kode_bidang untuk generator nomor surat.
            $table->foreignId('bidang_pembuat_id')->constrained('bidangs')->restrictOnDelete();
            $table->foreignId('diminta_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->string('file_dokumen')->nullable(); // path PDF final bertanda tangan
            $table->foreignId('dibuat_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_keluars');
    }
};
