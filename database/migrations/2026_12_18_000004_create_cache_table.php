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

        if (Schema::hasTable('cache')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "cache" ("key" varchar not null, "value" text not null, "expiration" integer not null, primary key ("key"));
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "cache_expiration_index" on "cache" ("expiration");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "cache"');
    }
};
