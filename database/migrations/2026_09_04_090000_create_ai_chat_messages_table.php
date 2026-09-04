<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * История чатов AI-агента (п.2 ТЗ AI-Аналитики: "Core API ... история чатов").
     * session_id — анонимная сессия с фронта (localStorage), не привязана к
     * пользователю: полноценной авторизации в Core API пока нет.
     */
    public function up(): void
    {
        Schema::create('ai_chat_messages', function (Blueprint $table) {
            $table->id();
            $table->uuid('session_id');
            $table->enum('role', ['user', 'assistant']);
            $table->text('text');
            $table->string('visualization')->nullable(); // bar | pie | table
            $table->json('cube_query')->nullable();
            $table->json('data')->nullable(); // строки, отданные Cube
            $table->boolean('error')->default(false);
            $table->timestamps();

            $table->index(['session_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_chat_messages');
    }
};
