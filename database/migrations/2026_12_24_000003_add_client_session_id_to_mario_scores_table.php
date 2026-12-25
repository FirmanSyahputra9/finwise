<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('mario_scores') || Schema::hasColumn('mario_scores', 'client_session_id')) {
            return;
        }

        Schema::table('mario_scores', function (Blueprint $table): void {
            $table->uuid('client_session_id')->nullable();
            $table->unique(['user_id', 'client_session_id'], 'mario_scores_user_session_unique');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('mario_scores') || ! Schema::hasColumn('mario_scores', 'client_session_id')) {
            return;
        }

        Schema::table('mario_scores', function (Blueprint $table): void {
            $table->dropUnique('mario_scores_user_session_unique');
            $table->dropColumn('client_session_id');
        });
    }
};
