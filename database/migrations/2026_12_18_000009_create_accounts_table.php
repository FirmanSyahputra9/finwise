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

        if (Schema::hasTable('accounts')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "accounts" ("id" integer primary key autoincrement not null, "user_id" integer not null, "name" varchar not null, "type" varchar not null default 'cash', "opening_balance" integer not null default '0', "color" varchar, "created_at" datetime, "updated_at" datetime, "deleted_at" datetime, foreign key("user_id") references "users"("id") on delete cascade);
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "accounts_user_deleted_idx" on "accounts" ("user_id", "deleted_at");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "accounts"');
    }
};
