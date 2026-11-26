<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Satu laporan disposisi bisa punya banyak lampiran bukti (1-ke-banyak). */
    public function up(): void
    {
        Schema::create('laporan_disposisi_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_disposisi_id')->constrained('laporan_disposisis')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('keterangan', 150)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_disposisi_files');
    }
};
