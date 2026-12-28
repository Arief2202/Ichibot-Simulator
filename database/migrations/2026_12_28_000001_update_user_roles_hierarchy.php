<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Upgrade existing role values to the new 4-tier hierarchy:
        // 1. superadmin (full access: Track, User, Battle, Play)
        // 2. panitia    (Track, Battle, Play)
        // 3. admin      (User, Play)
        // 4. anggota    (Play)
        DB::table('users')->where('role', 'admin')->update(['role' => 'superadmin']);
        DB::table('users')->where('role', 'peserta')->update(['role' => 'anggota']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('anggota')->change();
        });
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'superadmin')->update(['role' => 'admin']);
        DB::table('users')->where('role', 'anggota')->update(['role' => 'peserta']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('peserta')->change();
        });
    }
};
