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

        if (Schema::hasTable('mario_scores')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "mario_scores" ("id" integer primary key autoincrement not null, "user_id" integer not null, "score" integer not null, "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade);
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "mario_scores_score_index" on "mario_scores" ("score");
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "mario_scores_user_id_created_at_index" on "mario_scores" ("user_id", "created_at");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "mario_scores"');
    }
};
