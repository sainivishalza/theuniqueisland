<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hosts', function (Blueprint $table) {
            $table->string('language', 5)->default('en');
            $table->timestamp('email_bounced_at')->nullable();
            $table->timestamp('reported_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('hosts', fn (Blueprint $table) => $table->dropColumn(['language', 'email_bounced_at', 'reported_at']));
    }
};
