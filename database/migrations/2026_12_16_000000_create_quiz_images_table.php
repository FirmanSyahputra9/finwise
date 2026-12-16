<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_images', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->string('path')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_images');
    }
};
