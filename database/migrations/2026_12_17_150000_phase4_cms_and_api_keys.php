<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->json('target_paths')->nullable(); // null/empty = every page
            $table->string('style', 12)->default('info'); // info|promo|warning
        });

        Schema::create('api_keys', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('key_prefix', 12)->index();
            $table->string('key_hash', 64)->unique(); // sha256 of the full key; plaintext is shown once
            $table->unsignedInteger('rate_limit_per_minute')->default(120);
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_keys');
        Schema::table('banners', fn (Blueprint $t) => $t->dropColumn(['target_paths', 'style']));
    }
};
