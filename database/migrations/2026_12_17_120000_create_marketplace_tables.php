<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 40)->nullable()->after('email');
            $table->string('avatar')->nullable();
            $table->string('country', 2)->nullable();
            $table->string('locale', 8)->default('en');
            $table->string('currency', 3)->default('USD');
            $table->boolean('must_change_password')->default(false);
        });

        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('code', 2)->unique();
            $table->string('name');
            $table->string('flag', 8)->nullable();
            $table->string('currency', 3)->default('USD');
            $table->unsignedInteger('island_count')->default(0);
            $table->timestamps();
        });

        Schema::create('hosts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('display_name');
            $table->string('company')->nullable();
            $table->string('licence_no')->nullable();
            $table->text('bio')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending|approved|rejected|suspended
            $table->string('plan', 20)->default('free');
            $table->timestamps();
        });

        Schema::create('islands', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->foreignId('host_id')->nullable()->constrained()->nullOnDelete();
            $table->json('title');
            $table->json('tagline')->nullable();
            $table->json('description')->nullable();
            $table->string('listing_type', 10)->default('sale')->index(); // sale|rent|both
            $table->string('status', 12)->default('draft')->index();     // draft|pending|live|paused|sold|expired|rejected
            $table->string('country_code', 2)->nullable()->index();
            $table->string('region')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->string('nearest_city')->nullable();
            $table->decimal('distance_to_city_km', 8, 2)->nullable();
            $table->decimal('area_ha', 12, 2)->nullable()->index();
            $table->string('island_type', 12)->nullable();      // ocean|lake|river|atoll|coastal
            $table->string('ownership_type', 20)->nullable();   // freehold|torrens_title|tax_declaration|leasehold|corporation|other
            $table->unsignedSmallInteger('lease_years')->nullable();
            $table->decimal('sale_price', 15, 2)->nullable()->index();
            $table->string('sale_currency', 3)->default('USD');
            $table->decimal('rent_price_night', 12, 2)->nullable()->index();
            $table->decimal('rent_price_week', 12, 2)->nullable();
            $table->string('rent_currency', 3)->default('USD');
            $table->unsignedSmallInteger('min_nights')->nullable();
            $table->unsignedSmallInteger('max_guests')->nullable();
            $table->unsignedSmallInteger('bedrooms')->nullable();
            $table->unsignedSmallInteger('bathrooms')->nullable();
            $table->json('amenities')->nullable();
            $table->text('rules')->nullable();
            $table->text('cancellation_policy')->nullable();
            $table->string('video_url')->nullable();
            $table->string('source_url')->nullable();
            $table->boolean('is_featured')->default(false)->index();
            $table->boolean('is_verified')->default(false);
            $table->boolean('is_demo')->default(false)->index();
            $table->unsignedBigInteger('views')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description')->nullable();
            $table->timestamps();
            $table->index(['lat', 'lng']);
        });

        Schema::create('island_availability', function (Blueprint $table) {
            $table->id();
            $table->foreignId('island_id')->constrained()->cascadeOnDelete();
            $table->date('date_from');
            $table->date('date_to');
            $table->string('status', 10)->default('blocked'); // blocked|booked
            $table->timestamps();
            $table->index(['island_id', 'date_from', 'date_to']);
        });

        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('island_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 10)->default('general'); // buy|rent|general
            $table->string('name');
            $table->string('email');
            $table->string('phone', 40)->nullable();
            $table->text('message');
            $table->date('check_in')->nullable();
            $table->date('check_out')->nullable();
            $table->unsignedSmallInteger('guests')->nullable();
            $table->string('status', 12)->default('new')->index(); // new|contacted|closed
            $table->timestamps();
        });

        Schema::create('favourites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('island_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'island_id']);
        });

        Schema::create('saved_searches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->json('filters');
            $table->boolean('email_alerts')->default(true);
            $table->timestamp('last_alerted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('island_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('body')->nullable();
            $table->string('status', 10)->default('pending')->index(); // pending|approved|rejected
            $table->timestamps();
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->json('title');
            $table->json('blocks')->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description')->nullable();
            $table->boolean('is_published')->default(true);
            $table->string('kind', 10)->default('page'); // page|guide
            $table->timestamps();
        });

        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->string('location', 20)->index(); // header|footer
            $table->json('items');
            $table->timestamps();
        });

        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('link_url')->nullable();
            $table->string('position', 20)->default('top');
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->json('question');
            $table->json('answer');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_demo')->default(false);
            $table->timestamps();
        });

        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('author');
            $table->string('role')->nullable();
            $table->text('quote');
            $table->unsignedTinyInteger('rating')->default(5);
            $table->boolean('is_demo')->default(false);
            $table->timestamps();
        });

        Schema::create('redirects', function (Blueprint $table) {
            $table->id();
            $table->string('from_path')->unique();
            $table->string('to_url');
            $table->unsignedSmallInteger('status_code')->default(301);
            $table->timestamps();
        });

        Schema::create('scrape_queue', function (Blueprint $table) {
            $table->id();
            $table->string('source');
            $table->string('source_url')->unique();
            $table->json('facts')->nullable();
            $table->string('status', 12)->default('new')->index(); // new|contacted|permission|rejected
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['scrape_queue', 'redirects', 'testimonials', 'faqs', 'banners', 'menus', 'pages', 'reviews', 'saved_searches', 'favourites', 'enquiries', 'island_availability', 'islands', 'hosts', 'countries'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'avatar', 'country', 'locale', 'currency', 'must_change_password']);
        });
    }
};
