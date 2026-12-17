<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('islands', function (Blueprint $table) {
            $table->string('nearest_airport', 120)->nullable()->after('distance_to_city_km');
            $table->decimal('airport_distance_km', 8, 2)->nullable()->after('nearest_airport');
            $table->string('boat_access', 160)->nullable()->after('airport_distance_km'); // how you get there: boat, seaplane, bridge...
            $table->string('climate', 160)->nullable()->after('boat_access');
            $table->date('documents_expire_on')->nullable()->after('expires_at');          // lease or permit end date
            $table->timestamp('documents_reminder_sent_at')->nullable()->after('documents_expire_on');
        });
    }

    public function down(): void
    {
        Schema::table('islands', fn (Blueprint $t) => $t->dropColumn(['nearest_airport', 'airport_distance_km', 'boat_access', 'climate', 'documents_expire_on', 'documents_reminder_sent_at']));
    }
};
