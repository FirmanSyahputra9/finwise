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

        if (Schema::hasTable('chat_call_signals')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "chat_call_signals" ("id" integer primary key autoincrement not null, "chat_call_id" integer not null, "sender_id" integer not null, "type" varchar not null, "payload" text, "created_at" datetime, "updated_at" datetime, foreign key("chat_call_id") references "chat_calls"("id") on delete cascade, foreign key("sender_id") references "users"("id") on delete cascade);
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "chat_call_signals_chat_call_id_id_index" on "chat_call_signals" ("chat_call_id", "id");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "chat_call_signals"');
    }
};
