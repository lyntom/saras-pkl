<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Pivot many-to-many antara disposisis dan instruksis (checklist instruksi per disposisi). */
    public function up(): void
    {
        Schema::create('disposisi_instruksi', function (Blueprint $table) {
            $table->foreignId('disposisi_id')->constrained('disposisis')->cascadeOnDelete();
            $table->foreignId('instruksi_id')->constrained('instruksis')->cascadeOnDelete();

            // Composite primary key: cegah pasangan instruksi ganda pada satu disposisi.
            $table->primary(['disposisi_id', 'instruksi_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disposisi_instruksi');
    }
};
