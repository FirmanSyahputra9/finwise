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

        if (Schema::hasTable('chat_group_members')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "chat_group_members" ("chat_group_id" integer not null, "user_id" integer not null, "role" varchar not null default 'member', "created_at" datetime, "updated_at" datetime, foreign key("chat_group_id") references "chat_groups"("id") on delete cascade, foreign key("user_id") references "users"("id") on delete cascade, primary key ("chat_group_id", "user_id"));
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "chat_group_members"');
    }
};
