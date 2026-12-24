<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A broker's public website: their leads are matched to them by it.
        Schema::table('hosts', fn (Blueprint $table) => $table->string('website', 255)->nullable());

        // Lawyers we may invite to the directory. Nothing appears publicly until they agreed and an admin publishes them.
        Schema::table('providers', function (Blueprint $table) {
            $table->string('email', 160)->nullable();
            $table->string('jurisdiction', 160)->nullable();
            $table->string('bar_registration', 160)->nullable();
            $table->string('source_url', 255)->nullable();
            $table->string('island_experience', 300)->nullable();
            $table->string('invite_status', 10)->default('none'); // none | sent | agreed | declined
            // A candidate has not agreed yet; publishing still needs the date they agreed (checked in the admin form).
            $table->date('consented_on')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('providers', fn (Blueprint $table) => $table->dropColumn(['email', 'jurisdiction', 'bar_registration', 'source_url', 'island_experience', 'invite_status']));
        Schema::table('hosts', fn (Blueprint $table) => $table->dropColumn('website'));
    }
};
