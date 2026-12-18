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

        if (Schema::hasTable('monthly_budget_limits')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "monthly_budget_limits" ("id" integer primary key autoincrement not null, "user_id" integer not null, "month" integer not null, "year" integer not null, "amount" integer not null, "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade);
            SQL);
        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX "monthly_budget_limits_user_id_month_year_unique" on "monthly_budget_limits" ("user_id", "month", "year");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "monthly_budget_limits"');
    }
};
