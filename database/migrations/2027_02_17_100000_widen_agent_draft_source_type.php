<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // "lead_invite" and "lead_followup" are longer than the 10 characters this column had, so MySQL refused every invitation to a found firm.
        Schema::table('agent_drafts', fn (Blueprint $table) => $table->string('source_type', 20)->change());
    }

    public function down(): void
    {
        Schema::table('agent_drafts', fn (Blueprint $table) => $table->string('source_type', 10)->change());
    }
};
