<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('islands', function (Blueprint $table) {
            $table->timestamp('expiry_warned_at')->nullable()->after('expires_at'); // set once the "expires soon" email was sent
            $table->index(['status', 'expires_at'], 'islands_status_expires_idx');
        });
    }

    public function down(): void
    {
        Schema::table('islands', function (Blueprint $table) {
            $table->dropIndex('islands_status_expires_idx');
            $table->dropColumn('expiry_warned_at');
        });
    }
};
