<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_drafts', function (Blueprint $table) {
            $table->id();
            $table->string('source_type', 10); // mail | enquiry | chat
            $table->unsignedBigInteger('source_id')->nullable();
            $table->foreignId('deal_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('host_id')->nullable()->constrained()->nullOnDelete();
            $table->string('to_email', 160)->nullable();
            $table->string('subject', 250)->nullable();
            $table->text('incoming')->nullable();
            $table->text('body')->nullable();
            $table->string('intent', 30)->nullable();
            $table->string('status', 12)->default('draft')->index(); // draft | sent | discarded | handed_off
            $table->string('handoff_reason', 500)->nullable();
            $table->string('model', 60)->nullable();
            $table->unsignedInteger('input_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['source_type', 'source_id']);
        });
        Schema::create('agent_chats', function (Blueprint $table) {
            $table->id();
            $table->uuid('token')->unique();
            $table->foreignId('island_id')->nullable()->constrained()->nullOnDelete();
            $table->json('messages');
            $table->string('email', 160)->nullable();
            $table->timestamp('handed_off_at')->nullable();
            $table->timestamps();
        });
        // AI services the agent may use, tried in sort order. Keys are encrypted with the app key and never shown again in full.
        Schema::create('ai_providers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('base_url', 255);
            $table->string('model', 120);
            $table->text('api_key');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamp('last_ok_at')->nullable();
            $table->string('last_error', 120)->nullable();
            $table->timestamp('last_error_at')->nullable();
            $table->timestamps();
        });
        Schema::table('deals', fn (Blueprint $table) => $table->timestamp('agent_paused_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('deals', fn (Blueprint $table) => $table->dropColumn('agent_paused_at'));
        Schema::dropIfExists('ai_providers');
        Schema::dropIfExists('agent_chats');
        Schema::dropIfExists('agent_drafts');
    }
};
