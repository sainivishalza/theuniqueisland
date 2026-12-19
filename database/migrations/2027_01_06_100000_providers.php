<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('providers', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 20)->default('lawyer'); // lawyer | surveyor | service
            $table->string('name', 120);
            $table->string('country_code', 2)->nullable()->index();
            $table->string('role', 160)->nullable();
            $table->string('languages', 120)->nullable();
            $table->string('contact', 160);
            $table->string('fee_note', 160)->nullable();
            $table->date('consented_on'); // the day this person agreed to be listed
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('providers');
    }
};
