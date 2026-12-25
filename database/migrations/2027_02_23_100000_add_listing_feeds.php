<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hosts', function (Blueprint $table) {
            // A broker's own list of islands, read once a day: the owner enters the address after the broker agrees.
            $table->string('feed_url', 255)->nullable();
            $table->timestamp('feed_checked_at')->nullable();
            $table->string('feed_note', 255)->nullable();
        });
        // The broker's own reference for the island, so the next read updates it instead of adding another.
        Schema::table('islands', fn (Blueprint $table) => $table->string('external_ref', 80)->nullable()->index());
    }

    public function down(): void
    {
        Schema::table('hosts', fn (Blueprint $table) => $table->dropColumn(['feed_url', 'feed_checked_at', 'feed_note']));
        Schema::table('islands', function (Blueprint $table) {
            $table->dropIndex(['external_ref']);
            $table->dropColumn('external_ref');
        });
    }
};
