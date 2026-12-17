<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('islands', function (Blueprint $table) {
            $table->text('rejection_reason')->nullable()->after('status'); // shown to the host; cleared when approved
        });

        Schema::create('newsletter_subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('locale', 8)->default('en');
            $table->timestamp('confirmed_at')->nullable();     // double opt-in: only confirmed addresses may be mailed
            $table->timestamp('unsubscribed_at')->nullable();
            $table->string('source', 40)->default('footer');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_subscribers');
        Schema::table('islands', fn (Blueprint $t) => $t->dropColumn('rejection_reason'));
    }
};
