<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('islands', fn (Blueprint $t) => $t->json('model_labels')->nullable()); // [{text, position: "x y z"}]
    }

    public function down(): void
    {
        Schema::table('islands', fn (Blueprint $t) => $t->dropColumn('model_labels'));
    }
};
