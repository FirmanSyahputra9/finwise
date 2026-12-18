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

        if (Schema::hasTable('bloom_garden_saves')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "bloom_garden_saves" ("id" integer primary key autoincrement not null, "user_id" integer not null, "game_state" text not null, "profile" text not null, "nickname" varchar not null, "total_coins_earned" integer not null default '0', "season_coins_earned" integer not null default '0', "season_started_at" integer not null default '0', "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade);
            SQL);
        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX "bloom_garden_saves_user_id_unique" on "bloom_garden_saves" ("user_id");
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "bloom_garden_saves_season_coins_earned_user_id_index" on "bloom_garden_saves" ("season_coins_earned", "user_id");
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "bloom_garden_saves_total_coins_earned_user_id_index" on "bloom_garden_saves" ("total_coins_earned", "user_id");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "bloom_garden_saves"');
    }
};
