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
        Schema::table('recipes', function (Blueprint $table) {
            $table->index('difficulty');
            $table->index('prep_time');
        });

        Schema::table('meal_plans', function (Blueprint $table) {
            $table->index(['user_id', 'planned_date']);
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->index('is_read');
        });
    }

    public function down(): void
    {
        Schema::table('recipes', function (Blueprint $table) {
            $table->dropIndex(['difficulty']);
            $table->dropIndex(['prep_time']);
        });

        Schema::table('meal_plans', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'planned_date']);
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex(['is_read']);
        });
    }
};
