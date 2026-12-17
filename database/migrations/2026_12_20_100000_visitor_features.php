<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('island_price_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('island_id')->constrained()->cascadeOnDelete();
            $table->decimal('old_price', 15, 2);
            $table->decimal('new_price', 15, 2);
            $table->string('currency', 3);
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::table('saved_searches', function (Blueprint $table) {
            $table->string('alert_frequency', 10)->default('daily'); // daily | instant
        });
    }

    public function down(): void
    {
        Schema::table('saved_searches', fn (Blueprint $t) => $t->dropColumn('alert_frequency'));
        Schema::dropIfExists('island_price_changes');
    }
};
