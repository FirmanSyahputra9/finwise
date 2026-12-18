<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bloom_garden_saves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unique('user_id');
            $table->json('game_state');
            $table->json('profile');
            $table->string('nickname', 24);
            $table->unsignedBigInteger('total_coins_earned')->default(0);
            $table->unsignedBigInteger('season_coins_earned')->default(0);
            $table->unsignedBigInteger('season_started_at')->default(0);
            $table->timestamps();
            $table->index(['total_coins_earned', 'user_id']);
            $table->index(['season_coins_earned', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bloom_garden_saves');
    }
};
