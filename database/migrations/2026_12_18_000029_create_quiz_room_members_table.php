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

        if (Schema::hasTable('quiz_room_members')) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "quiz_room_members" ("id" integer primary key autoincrement not null, "quiz_room_id" integer not null, "user_id" integer not null, "joined_at" datetime not null default CURRENT_TIMESTAMP, "created_at" datetime, "updated_at" datetime, foreign key("quiz_room_id") references "quiz_rooms"("id") on delete cascade, foreign key("user_id") references "users"("id") on delete cascade);
            SQL);
        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX "quiz_room_members_quiz_room_id_user_id_unique" on "quiz_room_members" ("quiz_room_id", "user_id");
            SQL);
        DB::statement(<<<'SQL'
            CREATE INDEX "quiz_room_members_user_id_joined_at_index" on "quiz_room_members" ("user_id", "joined_at");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "quiz_room_members"');
    }
};
