<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_contact_nicknames', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('contact_id')->constrained('users')->cascadeOnDelete();
            $table->string('nickname', 50);
            $table->timestamps();
            $table->unique(['owner_id', 'contact_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_contact_nicknames');
    }
};
