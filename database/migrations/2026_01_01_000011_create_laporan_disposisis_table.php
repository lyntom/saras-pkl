<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_disposisis', function (Blueprint $table) {
            $table->id();
            // unique: satu laporan hasil per node disposisi (relasi 1-1).
            $table->foreignId('disposisi_id')->unique()->constrained('disposisis')->cascadeOnDelete();
            $table->text('uraian_hasil');
            $table->foreignId('dilaporkan_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_disposisis');
    }
};
