<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('islands', function (Blueprint $table) {
            $table->decimal('proposed_lat', 9, 6)->nullable();
            $table->decimal('proposed_lng', 9, 6)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('islands', fn (Blueprint $table) => $table->dropColumn(['proposed_lat', 'proposed_lng']));
    }
};
