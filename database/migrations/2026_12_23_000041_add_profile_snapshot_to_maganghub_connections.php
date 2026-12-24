<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maganghub_connections', function (Blueprint $table): void {
            $table->string('participant_name')->nullable();
            $table->date('internship_start_date')->nullable();
            $table->date('internship_end_date')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('maganghub_connections', function (Blueprint $table): void {
            $table->dropColumn(['participant_name', 'internship_start_date', 'internship_end_date']);
        });
    }
};
