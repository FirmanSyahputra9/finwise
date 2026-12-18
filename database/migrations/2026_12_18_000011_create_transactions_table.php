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

        if (Schema::hasTable('transactions')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "transactions" ("id" integer primary key autoincrement not null, "user_id" integer not null, "account_id" integer not null, "to_account_id" integer, "category_id" integer, "type" varchar not null, "amount" integer not null, "date" date not null, "note" varchar, "created_at" datetime, "updated_at" datetime, "client_id" varchar, "deleted_at" datetime, foreign key("user_id") references "users"("id") on delete cascade, foreign key("account_id") references "accounts"("id") on delete cascade, foreign key("to_account_id") references "accounts"("id") on delete cascade, foreign key("category_id") references "categories"("id") on delete set null);
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "transactions_user_deleted_idx" on "transactions" ("user_id", "deleted_at");
            SQL);
        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX "transactions_user_id_client_id_unique" on "transactions" ("user_id", "client_id");
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "transactions_user_id_date_index" on "transactions" ("user_id", "date");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "transactions"');
    }
};
