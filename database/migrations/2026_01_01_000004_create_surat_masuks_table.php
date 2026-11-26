<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_masuks', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_surat_asal', 100); // nomor dari instansi pengirim
            $table->date('tanggal_surat');           // tanggal surat fisik
            $table->date('tanggal_diterima');
            $table->string('asal_instansi', 150);
            $table->text('perihal');
            $table->enum('kategori', ['umum', 'undangan'])->default('umum');
            $table->string('file_scan')->nullable(); // path PDF, validasi <=5MB di aplikasi
            // Sifat surat ditentukan sekali oleh Kadis saat disposisi awal; null selama status masih baru.
            $table->enum('sifat_surat', ['biasa', 'penting', 'rahasia', 'sangat_segera'])->nullable();
            $table->enum('status', ['baru', 'proses', 'selesai'])->default('baru');
            // Kadis tujuan penerusan (nullable: belum tentu langsung dipilih saat input).
            $table->foreignId('diteruskan_ke')->nullable()->constrained('users')->nullOnDelete();
            // Arsiparis pencatat: restrict supaya surat tidak kehilangan jejak pencatat.
            $table->foreignId('dicatat_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_masuks');
    }
};
