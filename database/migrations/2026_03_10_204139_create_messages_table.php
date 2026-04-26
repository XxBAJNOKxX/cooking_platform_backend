<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Üzenetek — opcionális eszköz-hivatkozással (kölcsönzés-kontextus); olvasottság-index
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('receiver_id')->constrained('users')->cascadeOnDelete();
            $table->text('content');
            $table->foreignId('tool_id')->nullable()->constrained('kitchen_tools')->nullOnDelete();
            $table->string('type', 20)->default('text');
            $table->boolean('is_read')->default(false);
            $table->timestamps();
            
            $table->index('is_read');
            $table->index(['sender_id', 'receiver_id', 'created_at'], 'messages_sender_receiver_created_idx');
            $table->index(['receiver_id', 'is_read'], 'messages_receiver_is_read_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
