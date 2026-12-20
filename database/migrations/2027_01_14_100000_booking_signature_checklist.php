<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('callback_requests', fn (Blueprint $table) => $table->string('slot', 16)->nullable()->unique());
        Schema::table('hosts', fn (Blueprint $table) => $table->string('agreement_signature', 120)->nullable());
        Schema::table('deals', fn (Blueprint $table) => $table->json('checklist')->nullable());
    }

    public function down(): void
    {
        Schema::table('callback_requests', function (Blueprint $table) {
            $table->dropUnique(['slot']);
            $table->dropColumn('slot');
        });
        Schema::table('hosts', fn (Blueprint $table) => $table->dropColumn('agreement_signature'));
        Schema::table('deals', fn (Blueprint $table) => $table->dropColumn('checklist'));
    }
};
