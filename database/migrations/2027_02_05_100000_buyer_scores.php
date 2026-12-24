<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deals', function (Blueprint $table) {
            $table->unsignedTinyInteger('buyer_score')->nullable()->index();
            $table->json('buyer_signals')->nullable(); // signal => the buyer's own words that showed it
            $table->timestamp('scored_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('deals', fn (Blueprint $table) => $table->dropColumn(['buyer_score', 'buyer_signals', 'scored_at']));
    }
};
