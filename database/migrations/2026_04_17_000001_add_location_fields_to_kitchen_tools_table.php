<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kitchen_tools', function (Blueprint $table) {
            $table->string('country')->nullable()->after('address');
            $table->string('county')->nullable()->after('country');
            $table->string('city')->nullable()->after('county');
            $table->string('postal_code', 20)->nullable()->after('city');
            $table->string('street')->nullable()->after('postal_code');
            $table->string('house_number', 30)->nullable()->after('street');

            $table->index(['city']);
            $table->index(['is_available']);
        });
    }

    public function down(): void
    {
        Schema::table('kitchen_tools', function (Blueprint $table) {
            $table->dropIndex(['city']);
            $table->dropIndex(['is_available']);
            $table->dropColumn([
                'country',
                'county',
                'city',
                'postal_code',
                'street',
                'house_number',
            ]);
        });
    }
};
