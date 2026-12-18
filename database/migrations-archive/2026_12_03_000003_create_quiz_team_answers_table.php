<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_team_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('quiz_team_sessions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('question_index');
            $table->json('answers');
            $table->timestamps();
            $table->unique(['session_id', 'user_id', 'question_index']);
            $table->index(['session_id', 'question_index']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_team_answers');
    }
};
