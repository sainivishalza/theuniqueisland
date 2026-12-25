<?php

use App\Models\Conversation;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->string('buyer_country', 2)->nullable();
            $table->string('buyer_budget', 40)->nullable();
            $table->string('buyer_wants', 4)->nullable();
        });
        // Chats already here are read once.
        Conversation::whereIn('channel', ['whatsapp', 'facebook', 'instagram', 'site'])->chunkById(100, fn ($chunk) => $chunk->each->learnBuyer());
    }

    public function down(): void
    {
        Schema::table('conversations', fn (Blueprint $table) => $table->dropColumn(['buyer_country', 'buyer_budget', 'buyer_wants']));
    }
};
