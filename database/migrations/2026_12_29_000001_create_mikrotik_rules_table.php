<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mikrotik_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->cascadeOnDelete();
            $table->boolean('is_default')->default(false)->index();
            $table->string('name', 100)->nullable();
            $table->boolean('is_unlimited_speed')->default(false);
            $table->string('rate_limit', 64)->nullable(); // Format MikroTik rx/tx, misal: 5M/5M
            $table->boolean('is_unlimited_devices')->default(false);
            $table->unsignedSmallInteger('max_devices')->default(1);
            $table->boolean('is_active')->default(true)->index();
            $table->string('notes', 255)->nullable();
            $table->timestamps();
        });

        // Seed rule default global: maksimal 5 Mbps & maksimal 1 device
        DB::table('mikrotik_rules')->insert([
            'user_id' => null,
            'is_default' => true,
            'name' => 'Default WiFi',
            'is_unlimited_speed' => false,
            'rate_limit' => '5M/5M',
            'is_unlimited_devices' => false,
            'max_devices' => 1,
            'is_active' => true,
            'notes' => 'Aturan bawaan otomatis untuk semua user yang tidak memiliki rule khusus.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('mikrotik_rules');
    }
};
