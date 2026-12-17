<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('favourites', function (Blueprint $table) {
            $table->string('note', 500)->nullable();            // the person's private note on a saved island
            $table->timestamp('price_alerted_at')->nullable();  // last "price dropped" email, to avoid repeats
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('price_alerts')->default(true);
        });

        Schema::table('enquiries', function (Blueprint $table) {
            $table->decimal('offer_amount', 15, 2)->nullable()->after('guests');
            $table->string('offer_currency', 3)->nullable()->after('offer_amount');
        });
    }

    public function down(): void
    {
        Schema::table('enquiries', fn (Blueprint $t) => $t->dropColumn(['offer_amount', 'offer_currency']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('price_alerts'));
        Schema::table('favourites', fn (Blueprint $t) => $t->dropColumn(['note', 'price_alerted_at']));
    }
};
