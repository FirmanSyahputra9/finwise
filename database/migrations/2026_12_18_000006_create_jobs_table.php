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

        if (Schema::hasTable('jobs')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "jobs" ("id" integer primary key autoincrement not null, "queue" varchar not null, "payload" text not null, "attempts" integer not null, "reserved_at" integer, "available_at" integer not null, "created_at" integer not null);
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "jobs_queue_index" on "jobs" ("queue");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "jobs"');
    }
};
