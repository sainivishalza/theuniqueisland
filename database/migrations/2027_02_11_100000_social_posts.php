<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Posts for the Facebook Page and Instagram. Nothing is posted until the owner presses Publish or sets a time.
        Schema::create('social_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('island_id')->nullable()->constrained()->nullOnDelete();
            $table->string('channel', 10); // facebook | instagram
            $table->text('caption');
            $table->string('image_url', 1000)->nullable();
            $table->string('status', 10)->default('draft')->index(); // draft | scheduled | published | failed | discarded
            $table->timestamp('scheduled_at')->nullable()->index();
            $table->timestamp('published_at')->nullable();
            $table->string('external_id', 190)->nullable();
            $table->string('error', 300)->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_posts');
    }
};
