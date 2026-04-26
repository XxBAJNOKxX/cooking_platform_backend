<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Receptek tábla — szöveges leírás, lépések, prep_time/szervírozás/nehézség indexekkel
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('recipes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('title');
            $table->text('description')->nullable();
            $table->text('steps')->nullable();
            $table->integer('prep_time')->nullable()->comment('Elkészítési idő percekben');
            $table->unsignedTinyInteger('servings')->nullable();
            $table->string('difficulty')->nullable();
            $table->string('image_url')->nullable();
            $table->timestamps();
            
            $table->index('difficulty');
            $table->index('prep_time');
            $table->index(['user_id', 'created_at'], 'recipes_user_created_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recipes');
    }
};
