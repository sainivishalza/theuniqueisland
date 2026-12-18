<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('faqs', function (Blueprint $t) {
            $t->string('answered_by', 120)->nullable(); // only a real person who agreed to be named
            $t->string('answered_by_role', 160)->nullable();
        });
        Schema::table('enquiries', function (Blueprint $t) {
            $t->boolean('follow_up_consent')->default(false);
            $t->timestamp('follow_up_sent_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('faqs', fn (Blueprint $t) => $t->dropColumn(['answered_by', 'answered_by_role']));
        Schema::table('enquiries', fn (Blueprint $t) => $t->dropColumn(['follow_up_consent', 'follow_up_sent_at']));
    }
};
