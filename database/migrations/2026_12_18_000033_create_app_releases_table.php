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

        if (Schema::hasTable('app_releases')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "app_releases" ("id" integer primary key autoincrement not null, "version" varchar not null, "title" varchar not null, "new_features" text, "changed_features" text, "removed_features" text, "published_at" datetime, "created_by" integer, "created_at" datetime, "updated_at" datetime, foreign key("created_by") references "users"("id") on delete set null);
            SQL);
        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX "app_releases_version_unique" on "app_releases" ("version");
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "app_releases_published_at_index" on "app_releases" ("published_at");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "app_releases"');
    }
};
