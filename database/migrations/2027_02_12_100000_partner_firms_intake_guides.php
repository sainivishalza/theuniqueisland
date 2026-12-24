<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What each partner firm does (property transfer, immigration and visas, company formation) and in which countries.
        Schema::table('providers', function (Blueprint $table) {
            $table->json('services')->nullable();
            $table->json('countries_served')->nullable();
        });
        // The buyer's own answers before meeting a firm: only what they chose to share.
        Schema::table('deals', function (Blueprint $table) {
            $table->char('buyer_citizenship', 2)->nullable();
            $table->string('buying_as', 10)->nullable(); // person | company | unsure
            $table->string('buyer_timeline', 20)->nullable();
            $table->timestamp('meeting_requested_at')->nullable();
        });
        // Documents shared inside a deal's private chat, kept off the public disk.
        Schema::table('deal_messages', function (Blueprint $table) {
            $table->string('attachment_path', 300)->nullable();
            $table->string('attachment_name', 190)->nullable();
            $table->unsignedInteger('attachment_size')->nullable();
        });
        // One buying guide per country, written or approved by the owner after a partner firm checked it.
        Schema::create('country_guides', function (Blueprint $table) {
            $table->id();
            $table->char('country_code', 2)->unique();
            $table->text('foreign_ownership');
            $table->text('company_route')->nullable();
            $table->text('visa_note')->nullable();
            $table->foreignId('checked_by_provider_id')->nullable()->constrained('providers')->nullOnDelete();
            $table->date('checked_on')->nullable();
            $table->string('status', 10)->default('draft'); // draft | approved
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('country_guides');
        Schema::table('deal_messages', fn (Blueprint $table) => $table->dropColumn(['attachment_path', 'attachment_name', 'attachment_size']));
        Schema::table('deals', fn (Blueprint $table) => $table->dropColumn(['buyer_citizenship', 'buying_as', 'buyer_timeline', 'meeting_requested_at']));
        Schema::table('providers', fn (Blueprint $table) => $table->dropColumn(['services', 'countries_served']));
    }
};
