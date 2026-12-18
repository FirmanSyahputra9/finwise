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

        if (Schema::hasTable('push_subscriptions')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "push_subscriptions" ("id" integer primary key autoincrement not null, "user_id" integer not null, "endpoint_hash" varchar not null, "endpoint" text not null, "public_key" text not null, "auth_token" varchar not null, "content_encoding" varchar not null default 'aes128gcm', "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade);
            SQL);
        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX "push_subscriptions_endpoint_hash_unique" on "push_subscriptions" ("endpoint_hash");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "push_subscriptions"');
    }
};
