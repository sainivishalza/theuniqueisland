<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('island_calendar_feeds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('island_id')->constrained()->cascadeOnDelete();
            $table->string('url', 500);
            $table->timestamp('last_synced_at')->nullable();
            $table->string('last_error', 200)->nullable();
            $table->timestamps();
        });

        Schema::table('island_availability', function (Blueprint $table) {
            $table->foreignId('feed_id')->nullable()->constrained('island_calendar_feeds')->cascadeOnDelete(); // set when the dates came from a feed
        });
    }

    public function down(): void
    {
        Schema::table('island_availability', function (Blueprint $table) {
            $table->dropConstrainedForeignId('feed_id');
        });
        Schema::dropIfExists('island_calendar_feeds');
    }
};
