<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->index(['sender_id', 'receiver_id', 'created_at'], 'messages_sender_receiver_created_idx');
            $table->index(['receiver_id', 'is_read'], 'messages_receiver_is_read_idx');
        });

        Schema::table('recipes', function (Blueprint $table) {
            $table->index(['user_id', 'created_at'], 'recipes_user_created_idx');
        });

        Schema::table('meal_plans', function (Blueprint $table) {
            $table->index(['user_id', 'planned_date'], 'meal_plans_user_date_idx');
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex('messages_sender_receiver_created_idx');
            $table->dropIndex('messages_receiver_is_read_idx');
        });

        Schema::table('recipes', function (Blueprint $table) {
            $table->dropIndex('recipes_user_created_idx');
        });

        Schema::table('meal_plans', function (Blueprint $table) {
            $table->dropIndex('meal_plans_user_date_idx');
        });
    }
};
