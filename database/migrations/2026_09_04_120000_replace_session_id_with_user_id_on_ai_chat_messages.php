<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * История чата раньше была привязана к анонимному session_id (localStorage) -
 * теперь есть настоящая авторизация, история должна принадлежать
 * пользователю, а не браузерной вкладке.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Только тестовые строки с моих curl-прогонов, привязанные к анонимным
        // session_id - реальной истории пользователей тут ещё не было.
        DB::table('ai_chat_messages')->truncate();

        Schema::table('ai_chat_messages', function (Blueprint $table) {
            $table->dropIndex(['session_id', 'created_at']);
            $table->dropColumn('session_id');
            $table->foreignId('user_id')->after('id')->constrained()->cascadeOnDelete();
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('ai_chat_messages', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'created_at']);
            $table->dropConstrainedForeignId('user_id');
            $table->uuid('session_id')->after('id');
            $table->index(['session_id', 'created_at']);
        });
    }
};
