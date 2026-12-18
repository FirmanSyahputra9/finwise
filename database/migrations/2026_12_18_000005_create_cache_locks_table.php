<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            throw new RuntimeException('Consolidated migrations currently target SQLite.');
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "cache_locks" ("key" varchar not null, "owner" varchar not null, "expiration" integer not null, primary key ("key"));
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "cache_locks_expiration_index" on "cache_locks" ("expiration");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "cache_locks"');
    }
};
