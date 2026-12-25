<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A partner website that shows our islands on its own pages: who they are, their public code for the widget, and how many visitors the widget had.
        Schema::table('api_keys', function (Blueprint $table) {
            $table->string('partner_code', 30)->nullable()->unique()->after('name');
            $table->string('website', 255)->nullable()->after('partner_code');
            $table->string('contact_name', 120)->nullable()->after('website');
            $table->string('contact_email', 160)->nullable()->after('contact_name');
            $table->text('about')->nullable()->after('contact_email');
            $table->string('status', 10)->default('active')->after('about'); // pending | active | declined
            $table->unsignedBigInteger('widget_views')->default(0)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('api_keys', fn (Blueprint $table) => $table->dropColumn(['partner_code', 'website', 'contact_name', 'contact_email', 'about', 'status', 'widget_views']));
    }
};
