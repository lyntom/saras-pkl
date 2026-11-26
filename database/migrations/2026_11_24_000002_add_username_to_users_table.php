<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 30)->nullable()->unique();
        });

        $terpakai = [];
        DB::table('users')->select('id', 'email')->orderBy('id')->chunkById(200, function ($users) use (&$terpakai) {
            foreach ($users as $user) {
                $awalan = Str::lower(Str::ascii(Str::before($user->email, '@')));
                $dasar = substr(preg_replace('/[^a-z0-9._-]/', '-', $awalan) ?: 'user', 0, 30);
                $dasar = str_pad($dasar, 3, '0');
                $username = $dasar;
                $angka = 1;

                while (isset($terpakai[$username])) {
                    $akhiran = (string) $angka++;
                    $username = substr($dasar, 0, 30 - strlen($akhiran)).$akhiran;
                }

                DB::table('users')->where('id', $user->id)->update(['username' => $username]);
                $terpakai[$username] = true;
            }
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 30)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
