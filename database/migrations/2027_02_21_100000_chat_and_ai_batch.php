<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agent_chats', fn (Blueprint $table) => $table->string('phone', 30)->nullable()->after('email'));
        Schema::table('ai_providers', function (Blueprint $table) {
            // Kept for the chat box, so written drafts cannot use up its free allowance.
            $table->boolean('chat_only')->default(false)->after('is_active');
            // Set when the service says it is over its limit; it is not asked again before then.
            $table->timestamp('paused_until')->nullable()->after('chat_only');
        });
    }

    public function down(): void
    {
        Schema::table('agent_chats', fn (Blueprint $table) => $table->dropColumn('phone'));
        Schema::table('ai_providers', fn (Blueprint $table) => $table->dropColumn(['chat_only', 'paused_until']));
    }
};
