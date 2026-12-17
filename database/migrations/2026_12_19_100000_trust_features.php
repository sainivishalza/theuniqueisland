<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('islands', function (Blueprint $table) {
            $table->json('verification')->nullable()->after('is_verified'); // which checks an admin has done
            $table->timestamp('verified_at')->nullable()->after('verification');
        });
    }

    public function down(): void
    {
        Schema::table('islands', fn (Blueprint $t) => $t->dropColumn(['verification', 'verified_at']));
    }
};
