<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buyer_alerts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 160);
            $table->string('country_code', 2)->nullable();
            $table->string('listing', 5)->default('sale');
            $table->decimal('max_price', 15, 2)->nullable();
            $table->string('currency', 3)->default('USD');
            $table->decimal('min_ha', 10, 2)->nullable();
            $table->boolean('send_to_buyer')->default(false);
            $table->boolean('active')->default(true)->index();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();
        });
        Schema::create('deal_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deal_id')->constrained()->cascadeOnDelete();
            $table->string('by', 6); // buyer | seller
            $table->decimal('amount', 15, 2);
            $table->string('currency', 3);
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->date('due_on')->index();
            $table->foreignId('deal_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('host_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamp('done_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('deal_offers');
        Schema::dropIfExists('buyer_alerts');
    }
};
