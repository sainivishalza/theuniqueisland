<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The broker profile made when a found firm lists its first island through the link in our invitation.
        Schema::table('outreach_leads', fn (Blueprint $table) => $table->foreignId('host_id')->nullable()->after('provider_id')->constrained()->nullOnDelete());
    }

    public function down(): void
    {
        Schema::table('outreach_leads', function (Blueprint $table) {
            $table->dropConstrainedForeignId('host_id');
        });
    }
};
