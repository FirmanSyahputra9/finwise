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

        if (Schema::hasTable('quizzes')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "quizzes" ("id" integer primary key autoincrement not null, "user_id" integer not null, "title" varchar not null, "questions" text not null, "created_at" datetime, "updated_at" datetime, "duration_minutes" integer not null default '30', "description" text, "settings" text, "categories" text, "question_bank" text, foreign key("user_id") references "users"("id") on delete cascade);
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "quizzes_title_index" on "quizzes" ("title");
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "quizzes_user_id_created_at_index" on "quizzes" ("user_id", "created_at");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "quizzes"');
    }
};
