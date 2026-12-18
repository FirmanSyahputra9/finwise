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

        if (Schema::hasTable('users')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "users" ("id" integer primary key autoincrement not null, "name" varchar not null, "email" varchar not null, "email_verified_at" datetime, "password" varchar not null, "remember_token" varchar, "created_at" datetime, "updated_at" datetime, "profile_photo_path" varchar);
            SQL);
                    DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX "users_email_unique" on "users" ("email");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "users"');
    }
};
