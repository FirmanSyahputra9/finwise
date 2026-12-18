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

        if (Schema::hasTable('quiz_participants')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "quiz_participants" ("quiz_id" integer not null, "user_id" integer not null, "created_at" datetime not null default CURRENT_TIMESTAMP, foreign key("quiz_id") references "quizzes"("id") on delete cascade, foreign key("user_id") references "users"("id") on delete cascade, primary key ("quiz_id", "user_id"));
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "quiz_participants"');
    }
};
