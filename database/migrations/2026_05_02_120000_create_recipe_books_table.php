<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Receptkönyv — felhasználó által létrehozott, drag-droppal rendezhető és nyomtatható receptgyűjtemény.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recipe_books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->string('subtitle', 200)->nullable();
            $table->text('description')->nullable();
            $table->string('cover_image_url', 1024)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recipe_books');
    }
};
