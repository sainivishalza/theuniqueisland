<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hosts', function (Blueprint $table) {
            $table->boolean('is_broker')->default(false);
            $table->decimal('commission_percent', 5, 2)->nullable();
            $table->date('agreement_signed_on')->nullable();
            $table->string('agreement_ref', 160)->nullable();
        });

        Schema::create('deals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('island_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('host_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('enquiry_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('buyer_name', 120);
            $table->string('buyer_email', 160)->nullable();
            $table->string('stage', 20)->default('lead')->index();
            $table->string('currency', 3)->default('USD');
            $table->decimal('sale_value', 15, 2)->nullable();
            $table->decimal('commission_percent', 5, 2)->nullable();
            $table->decimal('commission_amount', 15, 2)->nullable();
            $table->date('paid_on')->nullable();
            $table->text('notes')->nullable(); // staff only
            $table->timestamps();
        });

        Schema::create('wanted_posts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 160);
            $table->string('listing_type', 10)->default('sale'); // sale | rent
            $table->string('country_code', 2)->nullable();
            $table->decimal('budget', 15, 2)->nullable();
            $table->string('currency', 3)->default('USD');
            $table->decimal('min_area_ha', 10, 2)->nullable();
            $table->text('description');
            $table->string('status', 10)->default('pending')->index();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedInteger('replies_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wanted_posts');
        Schema::dropIfExists('deals');
        Schema::table('hosts', fn (Blueprint $table) => $table->dropColumn(['is_broker', 'commission_percent', 'agreement_signed_on', 'agreement_ref']));
    }
};
