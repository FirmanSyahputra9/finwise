<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->json('settings')->nullable();
            $table->json('categories')->nullable();
            $table->json('question_bank')->nullable();
        });

        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->string('status', 20)->default('completed');
            $table->decimal('score_points', 12, 2)->nullable();
            $table->decimal('max_score_points', 12, 2)->nullable();
            $table->json('result_snapshot')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->dropColumn(['status', 'score_points', 'max_score_points', 'result_snapshot']);
        });

        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropColumn(['settings', 'categories', 'question_bank']);
        });
    }
};
