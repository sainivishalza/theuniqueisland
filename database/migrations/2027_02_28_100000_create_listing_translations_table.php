<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listing_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('island_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 5);
            $table->text('text');
            // Set when the owner approves it; a discarded draft is kept so it is not asked for again.
            $table->string('status', 10)->default('draft');
            $table->timestamps();
            $table->unique(['island_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listing_translations');
    }
};
