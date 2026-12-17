<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Filament app-based 2FA (TOTP). Both columns hold encrypted values.
            $table->text('app_authentication_secret')->nullable();
            $table->text('app_authentication_recovery_codes')->nullable();
        });

        // Listing pages sort/filter on these combinations; enquiries are read per island/status.
        Schema::table('islands', fn (Blueprint $t) => $t->index(['status', 'published_at'], 'islands_status_published_idx'));
        Schema::table('islands', fn (Blueprint $t) => $t->index(['status', 'listing_type', 'country_code'], 'islands_status_type_country_idx'));
        Schema::table('enquiries', fn (Blueprint $t) => $t->index(['island_id', 'status'], 'enquiries_island_status_idx'));
        Schema::table('reviews', fn (Blueprint $t) => $t->index(['island_id', 'status'], 'reviews_island_status_idx'));
        Schema::table('pages', fn (Blueprint $t) => $t->index(['kind', 'is_published'], 'pages_kind_published_idx'));
        Schema::table('saved_searches', fn (Blueprint $t) => $t->index(['email_alerts'], 'saved_searches_alerts_idx'));
    }

    public function down(): void
    {
        Schema::table('saved_searches', fn (Blueprint $t) => $t->dropIndex('saved_searches_alerts_idx'));
        Schema::table('pages', fn (Blueprint $t) => $t->dropIndex('pages_kind_published_idx'));
        Schema::table('reviews', fn (Blueprint $t) => $t->dropIndex('reviews_island_status_idx'));
        Schema::table('enquiries', fn (Blueprint $t) => $t->dropIndex('enquiries_island_status_idx'));
        Schema::table('islands', fn (Blueprint $t) => $t->dropIndex('islands_status_type_country_idx'));
        Schema::table('islands', fn (Blueprint $t) => $t->dropIndex('islands_status_published_idx'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['app_authentication_secret', 'app_authentication_recovery_codes']));
    }
};
