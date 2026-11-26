<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel disposisi bersifat self-referencing (pohon disposisi).
     * Setiap baris = satu node/langkah penerusan. parent_id menunjuk ke node
     * di atasnya; node dengan parent_id = null adalah disposisi awal dari Kadis.
     *
     * Contoh rantai: Kadis (parent null) → Sekretaris → Kabid → Staf.
     */
    public function up(): void
    {
        Schema::create('disposisis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('surat_masuk_id')->constrained('surat_masuks')->cascadeOnDelete();
            // Self reference. restrictOnDelete: node yang masih punya anak (sub-disposisi)
            // tidak boleh dihapus, supaya riwayat pohon disposisi resmi tetap utuh & tidak terputus.
            $table->foreignId('parent_id')->nullable()->constrained('disposisis')->restrictOnDelete();
            $table->foreignId('dari_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('kepada_user_id')->constrained('users')->restrictOnDelete();
            $table->text('catatan_arahan')->nullable();
            $table->enum('status', ['diteruskan', 'ditindaklanjuti', 'selesai'])->default('diteruskan');
            $table->dateTime('tanggal_disposisi');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disposisis');
    }
};
