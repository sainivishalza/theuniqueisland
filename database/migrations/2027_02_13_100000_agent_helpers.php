<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The agent's first version of a reply, kept so later drafts can follow the owner's edits.
        Schema::table('agent_drafts', function (Blueprint $table) {
            $table->text('original_body')->nullable();
        });
        // A buyer's viewing request: the dates they offered and how. The owner confirms every visit.
        Schema::table('deals', function (Blueprint $table) {
            $table->timestamp('viewing_requested_at')->nullable();
            $table->json('viewing_options')->nullable();
            $table->string('viewing_mode', 10)->nullable(); // visit | video
        });
    }

    public function down(): void
    {
        Schema::table('deals', fn (Blueprint $table) => $table->dropColumn(['viewing_requested_at', 'viewing_options', 'viewing_mode']));
        Schema::table('agent_drafts', fn (Blueprint $table) => $table->dropColumn('original_body'));
    }
};
