<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Columns and tables for the growth features: a "best offers by" date and building rules on a listing, buyers open to buying
     * together on a wanted post, buyers the owner verified (who may see private listings), sign-ups for the monthly live Q&A,
     * and buyers' reviews of the broker after a deal.
     */
    public function up(): void
    {
        Schema::table('islands', function (Blueprint $table) {
            $table->date('offers_by')->nullable()->after('sale_currency');
            $table->text('building_rules')->nullable()->after('rules');
        });
        Schema::table('wanted_posts', fn (Blueprint $table) => $table->boolean('co_buy')->default(false)->after('min_area_ha'));
        Schema::table('users', fn (Blueprint $table) => $table->timestamp('verified_buyer_at')->nullable());
        Schema::create('qa_signups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 160);
            $table->string('question', 1000)->nullable();
            $table->date('session_on')->nullable()->index();
            $table->timestamps();
            $table->unique(['email', 'session_on']);
        });
        Schema::create('broker_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('host_id')->constrained()->cascadeOnDelete();
            $table->foreignId('deal_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->unsignedTinyInteger('rating');
            $table->text('body')->nullable();
            $table->string('status', 10)->default('pending')->index(); // pending | approved | rejected
            $table->timestamps();
        });
        Schema::table('deals', fn (Blueprint $table) => $table->timestamp('review_asked_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('deals', fn (Blueprint $table) => $table->dropColumn('review_asked_at'));
        Schema::dropIfExists('broker_reviews');
        Schema::dropIfExists('qa_signups');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('verified_buyer_at'));
        Schema::table('wanted_posts', fn (Blueprint $table) => $table->dropColumn('co_buy'));
        Schema::table('islands', fn (Blueprint $table) => $table->dropColumn(['offers_by', 'building_rules']));
    }
};
