<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_tool_executions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('conversation_id')
                  ->constrained('ai_conversations')
                  ->cascadeOnDelete();
            $table->foreignId('message_id')
                  ->nullable()
                  ->constrained('ai_messages')
                  ->nullOnDelete();
            $table->string('tool_name');
            $table->json('parameters')->nullable();
            $table->enum('status', ['success', 'denied', 'failed'])->default('success');
            $table->string('result_summary')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'user_id']);
            $table->index(['conversation_id']);
            $table->index(['tool_name', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_tool_executions');
    }
};
