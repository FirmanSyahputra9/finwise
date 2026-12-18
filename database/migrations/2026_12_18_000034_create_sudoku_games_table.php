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

        if (Schema::hasTable('sudoku_games')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "sudoku_games" ("id" integer primary key autoincrement not null, "user_id" integer not null, "difficulty" varchar not null, "puzzle" text not null, "solution" text not null, "board" text not null, "status" varchar not null default 'playing', "mistakes" integer not null default '0', "score" integer not null default '0', "elapsed_seconds" integer not null default '0', "started_at" datetime not null, "completed_at" datetime, "created_at" datetime, "updated_at" datetime, "grid_size" integer not null default '9', "box_rows" integer not null default '3', "box_columns" integer not null default '3', "active_since" datetime, foreign key("user_id") references "users"("id") on delete cascade);
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "sudoku_games_status_score_index" on "sudoku_games" ("status", "score");
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "sudoku_games_user_id_status_created_at_index" on "sudoku_games" ("user_id", "status", "created_at");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "sudoku_games"');
    }
};
