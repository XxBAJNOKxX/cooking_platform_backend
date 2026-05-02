<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Receptkönyv — receptek pivot táblája, position oszloppal a sorrendezéshez.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recipe_book_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->string('note', 500)->nullable();
            $table->timestamps();

            $table->unique(['recipe_book_id', 'recipe_id']);
            $table->index(['recipe_book_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recipe_book_items');
    }
};
