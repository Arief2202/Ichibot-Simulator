<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('id_angkatan', 20)->nullable()->unique()->after('id');
            $table->string('email')->nullable()->change();
            $table->string('tempat_lahir', 100)->nullable()->after('remember_token');
            $table->date('tanggal_lahir')->nullable()->after('tempat_lahir');
            $table->string('nis', 32)->nullable()->after('tanggal_lahir');
            $table->string('nisn', 32)->nullable()->after('nis');
            $table->text('alamat')->nullable()->after('nisn');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['id_angkatan']);
            $table->dropColumn([
                'id_angkatan',
                'tempat_lahir',
                'tanggal_lahir',
                'nis',
                'nisn',
                'alamat',
            ]);
            $table->string('email')->nullable(false)->change();
        });
    }
};
