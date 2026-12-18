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

        if (Schema::hasTable('notifications')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "notifications" ("id" varchar not null, "type" varchar not null, "notifiable_type" varchar not null, "notifiable_id" integer not null, "data" text not null, "read_at" datetime, "created_at" datetime, "updated_at" datetime, "deleted_at" datetime, primary key ("id"));
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "notifications_notifiable_type_notifiable_id_index" on "notifications" ("notifiable_type", "notifiable_id");
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "notifications_owner_deleted_idx" on "notifications" ("notifiable_type", "notifiable_id", "deleted_at");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "notifications"');
    }
};
