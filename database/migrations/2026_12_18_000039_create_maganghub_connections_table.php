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

        if (Schema::hasTable('maganghub_connections')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "maganghub_connections" ("id" integer primary key autoincrement not null, "user_id" integer not null, "participant_id" varchar, "access_token" text not null, "token_type" varchar not null default ('Bearer'), "attendance_date" date, "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade on update no action);
            SQL);
        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX "maganghub_connections_user_id_unique" on "maganghub_connections" ("user_id");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "maganghub_connections"');
    }
};
