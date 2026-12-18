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

        if (Schema::hasTable('chat_groups')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "chat_groups" ("id" integer primary key autoincrement not null, "name" varchar not null, "creator_id" integer not null, "created_at" datetime, "updated_at" datetime, "retention_days" integer not null default '30', foreign key("creator_id") references "users"("id") on delete cascade);
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "chat_groups"');
    }
};
