<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sudoku_games', function (Blueprint $table) {
            $table->unsignedTinyInteger('grid_size')->default(9);
            $table->unsignedTinyInteger('box_rows')->default(3);
            $table->unsignedTinyInteger('box_columns')->default(3);
        });
    }

    public function down(): void
    {
        Schema::table('sudoku_games', function (Blueprint $table) {
            $table->dropColumn(['grid_size', 'box_rows', 'box_columns']);
        });
    }
};
