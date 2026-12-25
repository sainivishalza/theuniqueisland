<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deals', function (Blueprint $table) {
            // When the broker was told, in writing, which buyer we introduced.
            $table->timestamp('introduced_at')->nullable();
            // The last "did it sell?" round sent: 30, 90 or 180 days after the introduction.
            $table->unsignedSmallInteger('outcome_asked_days')->nullable();
            $table->string('broker_answer', 10)->nullable();
            $table->timestamp('broker_answered_at')->nullable();
            $table->string('buyer_answer', 10)->nullable();
            $table->timestamp('buyer_answered_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('deals', fn (Blueprint $table) => $table->dropColumn(['introduced_at', 'outcome_asked_days', 'broker_answer', 'broker_answered_at', 'buyer_answer', 'buyer_answered_at']));
    }
};
