<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_team_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('quiz_teams')->cascadeOnDelete();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->foreignId('started_by')->constrained('users')->cascadeOnDelete();
            $table->string('status', 16)->default('active');
            $table->unsignedSmallInteger('question_index')->default(0);
            $table->unsignedSmallInteger('score')->default(0);
            $table->unsignedSmallInteger('duration_minutes');
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->json('roster_snapshot');
            $table->json('questions_snapshot');
            $table->char('roster_key', 64);
            $table->json('final_answers')->nullable();
            $table->timestamps();
            $table->index(['quiz_id', 'status']);
            $table->index(['team_id', 'status']);
            $table->index(['quiz_id', 'team_id', 'roster_key', 'status', 'score']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_team_sessions');
    }
};
