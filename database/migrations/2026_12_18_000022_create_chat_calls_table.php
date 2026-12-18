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

        if (Schema::hasTable('chat_calls')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "chat_calls" ("id" integer primary key autoincrement not null, "uuid" varchar not null, "connection_id" integer not null, "caller_id" integer not null, "callee_id" integer not null, "status" varchar not null default 'ringing', "caller_seen_at" datetime, "callee_seen_at" datetime, "created_at" datetime, "updated_at" datetime, foreign key("connection_id") references "chat_connections"("id") on delete cascade, foreign key("caller_id") references "users"("id") on delete cascade, foreign key("callee_id") references "users"("id") on delete cascade);
            SQL);
        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX "chat_calls_uuid_unique" on "chat_calls" ("uuid");
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "chat_calls_callee_id_status_index" on "chat_calls" ("callee_id", "status");
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "chat_calls_connection_id_status_index" on "chat_calls" ("connection_id", "status");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "chat_calls"');
    }
};
