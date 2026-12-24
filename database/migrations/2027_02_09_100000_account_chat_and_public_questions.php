<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A signed-in customer's chat in their account, where the agent answers first and our team takes over.
        Schema::table('agent_chats', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('token')->constrained()->nullOnDelete();
        });
        // General buying questions are not about one island. Status "review": answered, waiting for the owner's approval.
        Schema::table('island_questions', function (Blueprint $table) {
            $table->foreignId('island_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('agent_chats', fn (Blueprint $table) => $table->dropConstrainedForeignId('user_id'));
    }
};
