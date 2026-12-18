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

        if (Schema::hasTable('quiz_attempts')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "quiz_attempts" ("id" integer primary key autoincrement not null, "quiz_id" integer not null, "user_id" integer not null, "score" integer not null, "total_questions" integer not null, "created_at" datetime, "updated_at" datetime, "status" varchar not null default ('completed'), "score_points" numeric, "max_score_points" numeric, "result_snapshot" text, "quiz_room_id" integer, "duration_seconds" integer, foreign key("user_id") references "users"("id") on delete cascade on update no action, foreign key("quiz_id") references "quizzes"("id") on delete cascade on update no action, foreign key("quiz_room_id") references "quiz_rooms"("id") on delete cascade);
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "quiz_attempts_quiz_id_user_id_score_index" on "quiz_attempts" ("quiz_id", "user_id", "score");
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "quiz_attempts_quiz_room_id_status_score_index" on "quiz_attempts" ("quiz_room_id", "status", "score");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "quiz_attempts"');
    }
};
