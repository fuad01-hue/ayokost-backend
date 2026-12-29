<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('chat_messages') && ! Schema::hasColumn('chat_messages', 'is_read')) {
            Schema::table('chat_messages', function (Blueprint $table) {
                $table->boolean('is_read')->default(false)->after('voice_duration');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('chat_messages') && Schema::hasColumn('chat_messages', 'is_read')) {
            Schema::table('chat_messages', function (Blueprint $table) {
                $table->dropColumn('is_read');
            });
        }
    }
};
