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

        if (Schema::hasTable('chat_read_positions')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "chat_read_positions" ("id" integer primary key autoincrement not null, "user_id" integer not null, "connection_id" integer, "group_id" integer, "last_read_message_id" integer, "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade, foreign key("connection_id") references "chat_connections"("id") on delete cascade, foreign key("group_id") references "chat_groups"("id") on delete cascade);
            SQL);
        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX "chat_read_positions_user_id_connection_id_unique" on "chat_read_positions" ("user_id", "connection_id");
            SQL);
        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX "chat_read_positions_user_id_group_id_unique" on "chat_read_positions" ("user_id", "group_id");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "chat_read_positions"');
    }
};
