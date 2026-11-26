<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('undangans', function (Blueprint $table) {
            $table->foreignId('diteruskan_ke')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('undangans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('diteruskan_ke');
        });
    }
};
