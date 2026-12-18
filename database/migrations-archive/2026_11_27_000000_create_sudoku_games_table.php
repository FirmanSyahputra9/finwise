<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sudoku_games', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('difficulty', 16);
            $table->json('puzzle');
            $table->json('solution');
            $table->json('board');
            $table->string('status', 16)->default('playing');
            $table->unsignedSmallInteger('mistakes')->default(0);
            $table->unsignedInteger('score')->default(0);
            $table->unsignedInteger('elapsed_seconds')->default(0);
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status', 'created_at']);
            $table->index(['status', 'score']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sudoku_games');
    }
};
