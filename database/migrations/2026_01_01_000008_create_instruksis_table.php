<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('instruksis', function (Blueprint $table) {
            $table->id();
            $table->string('nama_instruksi', 100);
            // soft-hide: sembunyikan instruksi lama dari checklist tanpa menghapus data historis.
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('instruksis');
    }
};
