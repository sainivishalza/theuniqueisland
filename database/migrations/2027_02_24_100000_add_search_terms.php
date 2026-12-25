<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Words and pages from a Google Search Console export the owner uploads.
        Schema::create('search_terms', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 6); // query | page
            $table->string('term', 255);
            $table->unsignedInteger('clicks')->default(0);
            $table->unsignedInteger('impressions')->default(0);
            $table->decimal('position', 6, 1)->default(0);
            $table->text('idea')->nullable();
            $table->timestamps();
            $table->index(['kind', 'term']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_terms');
    }
};
