<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** What a buyer chose to tell us on the enquiry form: their budget, when they want to buy, and how they will pay. All optional. */
    public function up(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            $table->string('budget_band', 12)->nullable()->after('offer_currency');
            $table->string('buyer_timeline', 8)->nullable()->after('budget_band');
            $table->string('funding', 12)->nullable()->after('buyer_timeline');
        });
    }

    public function down(): void
    {
        Schema::table('enquiries', fn (Blueprint $table) => $table->dropColumn(['budget_band', 'buyer_timeline', 'funding']));
    }
};
