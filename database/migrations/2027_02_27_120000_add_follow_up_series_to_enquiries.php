<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            // True only for people who agreed to more than one follow-up.
            $table->boolean('follow_up_series')->default(false);
            $table->timestamp('follow_up_early_at')->nullable();
            $table->timestamp('follow_up_late_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('enquiries', fn (Blueprint $table) => $table->dropColumn(['follow_up_series', 'follow_up_early_at', 'follow_up_late_at']));
    }
};
