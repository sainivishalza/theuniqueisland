<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** A call-back can now be a viewing booked on an island page: which island, the deal it joined, and the day the buyer would like to visit. */
    public function up(): void
    {
        Schema::table('callback_requests', function (Blueprint $table) {
            $table->foreignId('island_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->foreignId('deal_id')->nullable()->after('island_id')->constrained()->nullOnDelete();
            $table->date('visit_on')->nullable()->after('slot');
        });
    }

    public function down(): void
    {
        Schema::table('callback_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('deal_id');
            $table->dropConstrainedForeignId('island_id');
            $table->dropColumn('visit_on');
        });
    }
};
