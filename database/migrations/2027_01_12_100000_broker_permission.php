<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hosts', function (Blueprint $table) {
            $table->string('permission_status', 20)->default('not_contacted')->index();
            foreach (['contacted_at', 'followed_up_at', 'permission_at', 'availability_asked_at', 'availability_confirmed_at', 'agreement_accepted_at'] as $column) {
                $table->timestamp($column)->nullable();
            }
            $table->string('agreement_accepted_name', 160)->nullable();
            $table->decimal('rent_commission_percent', 5, 2)->nullable();
        });
        Schema::table('mail_messages', fn (Blueprint $table) => $table->json('attachments')->nullable());
    }

    public function down(): void
    {
        Schema::table('mail_messages', fn (Blueprint $table) => $table->dropColumn('attachments'));
        Schema::table('hosts', fn (Blueprint $table) => $table->dropColumn(['permission_status', 'contacted_at', 'followed_up_at', 'permission_at', 'availability_asked_at', 'availability_confirmed_at', 'agreement_accepted_at', 'agreement_accepted_name', 'rent_commission_percent']));
    }
};
