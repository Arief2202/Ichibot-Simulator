<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_simulator_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('active_track_slug', 64)->nullable();
            $table->unsignedTinyInteger('active_plan')->default(0);
            $table->longText('state_json');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_simulator_states');
    }
};
