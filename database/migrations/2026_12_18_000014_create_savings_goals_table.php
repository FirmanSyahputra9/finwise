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

        if (Schema::hasTable('savings_goals')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "savings_goals" ("id" integer primary key autoincrement not null, "user_id" integer not null, "name" varchar not null, "target_amount" integer not null, "saved_amount" integer not null default '0', "target_date" date, "created_at" datetime, "updated_at" datetime, "deleted_at" datetime, foreign key("user_id") references "users"("id") on delete cascade);
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "savings_goals_user_deleted_idx" on "savings_goals" ("user_id", "deleted_at");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "savings_goals"');
    }
};
