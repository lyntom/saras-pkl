<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('undangans', function (Blueprint $table) {
            $table->id();
            // Opsional: undangan mandiri tidak menempel pada surat masuk.
            // unique menjaga relasi 1-1 bila surat masuk memang dilampirkan.
            $table->foreignId('surat_masuk_id')->nullable()->unique()->constrained('surat_masuks')->cascadeOnDelete();
            $table->string('nama_acara', 150);
            $table->date('tanggal_pelaksanaan');
            $table->time('waktu_mulai');
            $table->string('tempat_acara', 200);
            $table->enum('jenis_pelaksanaan', ['offline', 'online', 'hybrid'])->default('offline');
            // Field acara online/hybrid — semua nullable.
            $table->string('nama_platform', 50)->nullable();
            $table->string('link_acara')->nullable();
            $table->string('meeting_id', 50)->nullable();
            $table->string('passcode', 50)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('undangans');
    }
};
