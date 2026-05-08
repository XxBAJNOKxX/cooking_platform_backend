<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('ingredient_recipe', function (Blueprint $table) {
            $table->index('recipe_id');
            $table->index('ingredient_id');
        });

        Schema::table('meal_plans', function (Blueprint $table) {
            $table->index('recipe_id');
            $table->index('planned_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ingredient_recipe', function (Blueprint $table) {
            $table->dropIndex(['recipe_id']);
            $table->dropIndex(['ingredient_id']);
        });

        Schema::table('meal_plans', function (Blueprint $table) {
            $table->dropIndex(['recipe_id']);
            $table->dropIndex(['planned_date']);
        });
    }
};
