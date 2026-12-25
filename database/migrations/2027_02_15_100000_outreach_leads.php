<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Island brokers and law firms the agent found on the web. Only facts from their own public pages: the site, a business address they publish, a few listing titles or services.
        Schema::create('outreach_leads', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 10); // broker | lawyer
            $table->string('name', 160);
            $table->string('domain', 190)->unique();
            $table->string('website', 255);
            $table->string('email', 190)->nullable()->index();
            $table->string('email_page', 255)->nullable();
            $table->string('country_code', 2)->nullable();
            $table->json('services')->nullable();
            $table->json('listings')->nullable();
            $table->unsignedSmallInteger('score')->default(0);
            $table->string('status', 12)->default('found')->index(); // found | no_email | contacted | replied | interested | declined | bounced | joined
            $table->string('found_by', 190)->nullable();
            $table->timestamp('contacted_at')->nullable();
            $table->timestamp('followed_up_at')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->foreignId('provider_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['kind', 'status']);
        });

        // Addresses and domains that are never written to again: people who said no, and addresses that bounced.
        Schema::create('outreach_suppressions', function (Blueprint $table) {
            $table->id();
            $table->string('email', 190)->nullable()->unique();
            $table->string('domain', 190)->nullable()->index();
            $table->string('reason', 20);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outreach_suppressions');
        Schema::dropIfExists('outreach_leads');
    }
};
