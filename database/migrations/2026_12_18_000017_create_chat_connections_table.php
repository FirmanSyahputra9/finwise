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

        if (Schema::hasTable('chat_connections')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "chat_connections" ("id" integer primary key autoincrement not null, "user_one_id" integer not null, "user_two_id" integer not null, "requested_by" integer not null, "status" varchar not null default 'pending', "created_at" datetime, "updated_at" datetime, "retention_days" integer not null default '30', foreign key("user_one_id") references "users"("id") on delete cascade, foreign key("user_two_id") references "users"("id") on delete cascade, foreign key("requested_by") references "users"("id") on delete cascade);
            SQL);
        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX "chat_connections_user_one_id_user_two_id_unique" on "chat_connections" ("user_one_id", "user_two_id");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "chat_connections"');
    }
};
