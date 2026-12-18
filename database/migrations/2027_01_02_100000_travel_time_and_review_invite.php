<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('islands', fn (Blueprint $t) => $t->unsignedSmallInteger('airport_minutes')->nullable()->after('airport_distance_km'));
        Schema::table('enquiries', fn (Blueprint $t) => $t->timestamp('review_invited_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('islands', fn (Blueprint $t) => $t->dropColumn('airport_minutes'));
        Schema::table('enquiries', fn (Blueprint $t) => $t->dropColumn('review_invited_at'));
    }
};
