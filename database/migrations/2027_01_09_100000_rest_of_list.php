<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('islands', function (Blueprint $table) {
            $table->boolean('rent_to_buy')->default(false);
            $table->boolean('is_private')->default(false)->index();
        });
        Schema::table('enquiries', fn (Blueprint $table) => $table->string('ref', 40)->nullable());

        Schema::create('document_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('island_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 10)->default('pending');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->unique(['island_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_requests');
        Schema::table('enquiries', fn (Blueprint $table) => $table->dropColumn('ref'));
        Schema::table('islands', fn (Blueprint $table) => $table->dropColumn(['rent_to_buy', 'is_private']));
    }
};
