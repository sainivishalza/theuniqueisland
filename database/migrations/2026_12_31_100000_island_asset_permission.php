<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('islands', function (Blueprint $table) {
            $table->string('asset_source', 20)->nullable()->after('source_url'); // where the photos and text came from
            $table->date('permission_date')->nullable()->after('asset_source');
        });
    }

    public function down(): void
    {
        Schema::table('islands', fn (Blueprint $t) => $t->dropColumn(['asset_source', 'permission_date']));
    }
};
