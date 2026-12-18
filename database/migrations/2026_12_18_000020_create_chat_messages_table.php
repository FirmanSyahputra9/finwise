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

        if (Schema::hasTable('chat_messages')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "chat_messages" ("id" integer primary key autoincrement not null, "connection_id" integer, "sender_id" integer not null, "body" text not null, "created_at" datetime, "updated_at" datetime, "group_id" integer, foreign key("sender_id") references "users"("id") on delete cascade on update no action, foreign key("connection_id") references "chat_connections"("id") on delete cascade on update no action, foreign key("group_id") references "chat_groups"("id") on delete cascade);
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "chat_messages_connection_id_id_index" on "chat_messages" ("connection_id", "id");
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "chat_messages_group_id_id_index" on "chat_messages" ("group_id", "id");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "chat_messages"');
    }
};
