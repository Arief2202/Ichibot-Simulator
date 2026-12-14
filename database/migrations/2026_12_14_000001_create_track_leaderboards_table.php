<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('track_leaderboards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('track_id')->constrained('tracks')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('best_time_ms');
            $table->string('start_id', 32)->nullable();
            $table->unsignedTinyInteger('plan_no')->nullable();
            $table->timestamp('achieved_at')->useCurrent();
            $table->timestamps();

            $table->unique(['track_id', 'user_id']);
            $table->index(['track_id', 'best_time_ms']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('track_leaderboards');
    }
};
