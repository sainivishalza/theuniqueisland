<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Every step of checking that a seller really owns an island: an ID check, a registry look-up, the agent's first checks, a lawyer's confirmation.
        // Only results are kept: never an ID number, a photo of an ID or a face scan (those stay with the ID check provider).
        Schema::create('ownership_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('island_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('host_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('kind', 12); // id | registry | first_pass | lawyer
            $table->string('status', 14)->default('pending'); // pending | passed | needs_review | failed
            $table->string('provider', 40)->nullable();
            $table->string('reference', 120)->nullable()->index();
            $table->json('details')->nullable();
            $table->foreignId('provider_id')->nullable()->constrained('providers')->nullOnDelete();
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('checked_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['island_id', 'kind']);
        });
        // Each country's land registry: an official open search or API the site may query, or a portal that needs the owner to sign in himself.
        Schema::create('country_registries', function (Blueprint $table) {
            $table->id();
            $table->char('country_code', 2)->unique();
            $table->string('name', 160);
            $table->string('url', 500);
            $table->string('access', 12)->default('login'); // open_api | open_search | login
            $table->string('lookup_url', 500)->nullable(); // with {title} where the title number goes
            $table->boolean('automation_allowed')->default(false);
            $table->text('checklist')->nullable();
            $table->timestamps();
        });
        Schema::table('islands', function (Blueprint $table) {
            $table->string('title_owner_name', 160)->nullable();
            $table->string('title_number', 80)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('islands', fn (Blueprint $table) => $table->dropColumn(['title_owner_name', 'title_number']));
        Schema::dropIfExists('country_registries');
        Schema::dropIfExists('ownership_checks');
    }
};
