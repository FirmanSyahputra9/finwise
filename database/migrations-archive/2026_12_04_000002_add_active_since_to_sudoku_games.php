<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sudoku_games', function (Blueprint $table) {
            $table->timestamp('active_since')->nullable();
        });

        DB::table('sudoku_games')
            ->where('status', 'playing')
            ->update(['active_since' => now()]);
    }

    public function down(): void
    {
        Schema::table('sudoku_games', function (Blueprint $table) {
            $table->dropColumn('active_since');
        });
    }
};
