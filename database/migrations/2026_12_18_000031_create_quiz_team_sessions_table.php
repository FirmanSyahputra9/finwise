<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            throw new RuntimeException('Consolidated migrations currently target SQLite.');
        }

        if (Schema::hasTable('quiz_team_sessions')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "quiz_team_sessions" ("id" integer primary key autoincrement not null, "team_id" integer not null, "quiz_id" integer not null, "started_by" integer not null, "status" varchar not null default 'active', "question_index" integer not null default '0', "score" integer not null default '0', "duration_minutes" integer not null, "started_at" datetime not null, "finished_at" datetime, "roster_snapshot" text not null, "questions_snapshot" text not null, "roster_key" varchar not null, "final_answers" text, "created_at" datetime, "updated_at" datetime, "answer_selections" text, foreign key("team_id") references "quiz_teams"("id") on delete cascade, foreign key("quiz_id") references "quizzes"("id") on delete cascade, foreign key("started_by") references "users"("id") on delete cascade);
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "quiz_team_sessions_quiz_id_status_index" on "quiz_team_sessions" ("quiz_id", "status");
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "quiz_team_sessions_team_id_status_index" on "quiz_team_sessions" ("team_id", "status");
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "quiz_team_sessions_quiz_id_team_id_roster_key_status_score_index" on "quiz_team_sessions" ("quiz_id", "team_id", "roster_key", "status", "score");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "quiz_team_sessions"');
    }
};
