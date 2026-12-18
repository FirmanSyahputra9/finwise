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

        if (Schema::hasTable('password_reset_tokens')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "password_reset_tokens" ("email" varchar not null, "token" varchar not null, "created_at" datetime, primary key ("email"));
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "password_reset_tokens"');
    }
};
