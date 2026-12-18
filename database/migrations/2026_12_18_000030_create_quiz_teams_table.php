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

        if (Schema::hasTable('quiz_teams')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "quiz_teams" ("id" integer primary key autoincrement not null, "quiz_id" integer not null, "leader_id" integer not null, "name" varchar not null, "created_at" datetime, "updated_at" datetime, "member_ids" text, "members" text, "invitee_ids" text, foreign key("quiz_id") references "quizzes"("id") on delete cascade, foreign key("leader_id") references "users"("id") on delete cascade);
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "quiz_teams_quiz_id_leader_id_index" on "quiz_teams" ("quiz_id", "leader_id");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "quiz_teams"');
    }
};
