<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            throw new RuntimeException('Consolidated migrations currently target SQLite.');
        }

        DB::statement(<<<'SQL'
            CREATE TABLE "quiz_images" ("id" varchar not null, "quiz_id" integer not null, "path" varchar not null, "created_at" datetime, "updated_at" datetime, foreign key("quiz_id") references "quizzes"("id") on delete cascade, primary key ("id"));
            SQL);
        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX "quiz_images_path_unique" on "quiz_images" ("path");
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "quiz_images"');
    }
};
