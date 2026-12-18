<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enquiries', fn (Blueprint $t) => $t->timestamp('post_stay_sent_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('enquiries', fn (Blueprint $t) => $t->dropColumn('post_stay_sent_at'));
    }
};
