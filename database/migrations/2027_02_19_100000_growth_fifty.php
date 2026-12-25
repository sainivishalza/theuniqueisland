<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Columns and tables for the batch of 50: nearest hospital and supply port, island packages, lead sources, a second broker on a deal, buyers' email choices, surveys, valuation requests, slow page records and voice notes. */
    public function up(): void
    {
        Schema::table('islands', function (Blueprint $table) {
            $table->string('nearest_hospital', 160)->nullable();
            $table->decimal('hospital_km', 8, 1)->nullable();
            $table->string('supply_port', 160)->nullable();
            $table->decimal('supply_port_km', 8, 1)->nullable();
        });
        Schema::create('island_packages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('title', 160);
            $table->text('intro')->nullable();
            $table->json('island_ids');
            $table->boolean('is_published')->default(false)->index();
            $table->timestamps();
        });
        Schema::table('enquiries', function (Blueprint $table) {
            $table->string('utm_source', 80)->nullable();
            $table->string('utm_medium', 80)->nullable();
            $table->string('utm_campaign', 120)->nullable();
            $table->string('referrer_host', 160)->nullable();
            $table->string('voice_note', 255)->nullable();
            $table->string('headline_variant', 2)->nullable();
            $table->timestamp('survey_sent_at')->nullable();
        });
        Schema::table('deals', function (Blueprint $table) {
            $table->foreignId('co_host_id')->nullable()->constrained('hosts')->nullOnDelete();
            $table->decimal('co_host_share', 5, 2)->nullable(); // percent of the commission that goes to the second broker
            $table->timestamp('survey_sent_at')->nullable();
        });
        Schema::create('email_preferences', function (Blueprint $table) {
            $table->id();
            $table->string('email', 190)->unique();
            $table->boolean('island_alerts')->default(true);
            $table->boolean('deal_updates')->default(true);
            $table->boolean('surveys')->default(true);
            $table->boolean('reminders')->default(true);
            $table->timestamp('unsubscribed_all_at')->nullable();
            $table->timestamps();
        });
        Schema::create('survey_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deal_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('enquiry_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reason', 40);
            $table->text('note')->nullable();
            $table->timestamps();
        });
        Schema::create('valuation_requests', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 160);
            $table->char('country_code', 2)->nullable();
            $table->decimal('area_ha', 10, 2)->nullable();
            $table->string('island_type', 40)->nullable();
            $table->text('details')->nullable();
            $table->decimal('estimate_low', 14, 2)->nullable();
            $table->decimal('estimate_high', 14, 2)->nullable();
            $table->string('status', 20)->default('new')->index();
            $table->timestamps();
        });
        Schema::create('slow_requests', function (Blueprint $table) {
            $table->id();
            $table->string('path', 255);
            $table->string('kind', 10); // page | query
            $table->unsignedInteger('ms');
            $table->text('detail')->nullable();
            $table->timestamp('created_at')->index();
        });
        Schema::create('whatsapp_subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 32)->unique();
            $table->string('locale', 8)->default('en');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('unsubscribed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('enquiry_starts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('island_id')->constrained()->cascadeOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('reminded_at')->nullable();
            $table->unique(['user_id', 'island_id']);
        });
        Schema::table('outreach_leads', fn (Blueprint $table) => $table->timestamp('opened_at')->nullable());
        Schema::table('hosts', fn (Blueprint $table) => $table->timestamp('opened_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('hosts', fn (Blueprint $table) => $table->dropColumn('opened_at'));
        Schema::table('outreach_leads', fn (Blueprint $table) => $table->dropColumn('opened_at'));
        Schema::dropIfExists('enquiry_starts');
        Schema::dropIfExists('whatsapp_subscribers');
        Schema::dropIfExists('slow_requests');
        Schema::dropIfExists('valuation_requests');
        Schema::dropIfExists('survey_answers');
        Schema::dropIfExists('email_preferences');
        Schema::table('deals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('co_host_id');
            $table->dropColumn(['co_host_share', 'survey_sent_at']);
        });
        Schema::table('enquiries', fn (Blueprint $table) => $table->dropColumn(['utm_source', 'utm_medium', 'utm_campaign', 'referrer_host', 'voice_note', 'headline_variant', 'survey_sent_at']));
        Schema::dropIfExists('island_packages');
        Schema::table('islands', fn (Blueprint $table) => $table->dropColumn(['nearest_hospital', 'hospital_km', 'supply_port', 'supply_port_km']));
    }
};
