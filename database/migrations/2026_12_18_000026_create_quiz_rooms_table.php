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

        if (Schema::hasTable('quiz_rooms')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "quiz_rooms" ("id" integer primary key autoincrement not null, "uuid" varchar not null, "quiz_id" integer not null, "creator_id" integer not null, "name" varchar not null, "welcome_message" text, "starts_at" datetime not null, "ends_at" datetime not null, "leaderboard_visibility" varchar not null default 'all_joined', "result_visibility" varchar not null default 'none', "created_at" datetime, "updated_at" datetime, foreign key("quiz_id") references "quizzes"("id") on delete cascade, foreign key("creator_id") references "users"("id") on delete cascade);
            SQL);
        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX "quiz_rooms_uuid_unique" on "quiz_rooms" ("uuid");
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "quiz_rooms_creator_id_starts_at_ends_at_index" on "quiz_rooms" ("creator_id", "starts_at", "ends_at");
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "quiz_rooms_quiz_id_starts_at_ends_at_index" on "quiz_rooms" ("quiz_id", "starts_at", "ends_at");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "quiz_rooms"');
    }
};
