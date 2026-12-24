<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A draft for a WhatsApp, Facebook or Instagram message belongs to that conversation and is sent from Admin, Inbox.
        Schema::table('agent_drafts', function (Blueprint $table) {
            $table->foreignId('conversation_id')->nullable()->after('host_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('agent_drafts', fn (Blueprint $table) => $table->dropConstrainedForeignId('conversation_id'));
    }
};
