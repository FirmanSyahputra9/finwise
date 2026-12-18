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

        if (Schema::hasTable('sessions')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "sessions" ("id" varchar not null, "user_id" integer, "ip_address" varchar, "user_agent" text, "payload" text not null, "last_activity" integer not null, primary key ("id"));
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "sessions_last_activity_index" on "sessions" ("last_activity");
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "sessions_user_id_index" on "sessions" ("user_id");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "sessions"');
    }
};
