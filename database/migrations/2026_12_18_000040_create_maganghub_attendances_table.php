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

        if (Schema::hasTable('maganghub_attendances')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "maganghub_attendances" ("id" integer primary key autoincrement not null, "user_id" integer not null, "date" date not null, "status" varchar not null, "approval_status" varchar, "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade);
            SQL);
        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX "maganghub_attendances_user_id_date_unique" on "maganghub_attendances" ("user_id", "date");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "maganghub_attendances"');
    }
};
