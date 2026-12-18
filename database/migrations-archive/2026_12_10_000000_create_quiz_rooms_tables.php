<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_rooms', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->foreignId('creator_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 120);
            $table->text('welcome_message')->nullable();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->string('leaderboard_visibility', 24)->default('all_joined');
            $table->string('result_visibility', 24)->default('none');
            $table->timestamps();
            $table->index(['creator_id', 'starts_at', 'ends_at']);
            $table->index(['quiz_id', 'starts_at', 'ends_at']);
        });

        Schema::create('quiz_room_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_room_id')->constrained('quiz_rooms')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamps();
            $table->unique(['quiz_room_id', 'user_id']);
            $table->index(['user_id', 'joined_at']);
        });

        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->foreignId('quiz_room_id')->nullable()->after('quiz_id')->constrained('quiz_rooms')->cascadeOnDelete();
            $table->unsignedInteger('duration_seconds')->nullable()->after('status');
            $table->index(['quiz_room_id', 'status', 'score']);
        });
    }

    public function down(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->dropForeign(['quiz_room_id']);
            $table->dropIndex(['quiz_room_id', 'status', 'score']);
            $table->dropColumn(['quiz_room_id', 'duration_seconds']);
        });
        Schema::dropIfExists('quiz_room_members');
        Schema::dropIfExists('quiz_rooms');
    }
};
