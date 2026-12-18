<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maganghub_connections', function (Blueprint $table) {
            $table->uuid('participant_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('maganghub_connections', function (Blueprint $table) {
            $table->uuid('participant_id')->nullable(false)->change();
        });
    }
};
