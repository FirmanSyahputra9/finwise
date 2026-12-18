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

        if (Schema::hasTable('bloom_game_settings')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "bloom_game_settings" ("id" integer primary key autoincrement not null, "settings" text not null, "created_at" datetime, "updated_at" datetime);
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "bloom_game_settings"');
    }
};
