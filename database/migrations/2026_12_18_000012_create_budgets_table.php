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

        if (Schema::hasTable('budgets')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "budgets" ("id" integer primary key autoincrement not null, "user_id" integer not null, "category_id" integer not null, "amount" integer not null, "month" integer not null, "year" integer not null, "created_at" datetime, "updated_at" datetime, "deleted_at" datetime, foreign key("user_id") references "users"("id") on delete cascade, foreign key("category_id") references "categories"("id") on delete cascade);
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "budgets_user_deleted_idx" on "budgets" ("user_id", "deleted_at");
            SQL);
        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX "budgets_user_id_category_id_month_year_unique" on "budgets" ("user_id", "category_id", "month", "year");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "budgets"');
    }
};
