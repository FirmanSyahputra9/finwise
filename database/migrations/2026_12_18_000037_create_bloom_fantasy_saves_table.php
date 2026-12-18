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

        if (Schema::hasTable('bloom_fantasy_saves')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "bloom_fantasy_saves" ("id" integer primary key autoincrement not null, "user_id" integer not null, "fantasy_state" text not null, "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade);
            SQL);
        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX "bloom_fantasy_saves_user_id_unique" on "bloom_fantasy_saves" ("user_id");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "bloom_fantasy_saves"');
    }
};
