<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->foreignId('tool_id')
                ->nullable()
                ->after('content')
                ->constrained('kitchen_tools')
                ->nullOnDelete();

            $table->string('type', 20)->default('text')->after('tool_id');
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tool_id');
            $table->dropColumn('type');
        });
    }
};
