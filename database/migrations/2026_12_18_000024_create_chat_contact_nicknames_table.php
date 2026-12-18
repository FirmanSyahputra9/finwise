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

        if (Schema::hasTable('chat_contact_nicknames')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "chat_contact_nicknames" ("id" integer primary key autoincrement not null, "owner_id" integer not null, "contact_id" integer not null, "nickname" varchar not null, "created_at" datetime, "updated_at" datetime, foreign key("owner_id") references "users"("id") on delete cascade, foreign key("contact_id") references "users"("id") on delete cascade);
            SQL);
        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX "chat_contact_nicknames_owner_id_contact_id_unique" on "chat_contact_nicknames" ("owner_id", "contact_id");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "chat_contact_nicknames"');
    }
};
