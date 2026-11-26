<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('undangan_pesertas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('undangan_id')->constrained('undangans')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('status_kehadiran', ['menunggu_konfirmasi', 'menghadiri', 'tidak_menghadiri'])
                ->default('menunggu_konfirmasi');
            $table->text('alasan_tidak_hadir')->nullable(); // wajib diisi (validasi app) kalau tidak hadir
            $table->timestamps();

            // Cegah satu user ditugaskan dua kali ke undangan yang sama.
            $table->unique(['undangan_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('undangan_pesertas');
    }
};
