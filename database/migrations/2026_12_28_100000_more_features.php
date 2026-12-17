<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('islands', function (Blueprint $table) {
            $table->date('site_visited_on')->nullable();                 // set by our team after a visit or independent confirmation
            $table->text('guest_info')->nullable();                      // host's "before you go" notes: supplies, transfers, clinic
            $table->decimal('rent_price_month', 12, 2)->nullable();      // long-stay price
        });

        Schema::table('enquiries', function (Blueprint $table) {
            $table->timestamp('chased_at')->nullable();      // host reminded that nobody answered
            $table->timestamp('escalated_at')->nullable();   // our team told that nobody answered
        });

        Schema::create('callback_requests', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 160);
            $table->string('phone', 40);
            $table->string('topic', 40);
            $table->string('preferred_time', 120)->nullable();
            $table->text('message')->nullable();
            $table->string('status', 12)->default('new')->index(); // new | done
            $table->timestamps();
        });

        Schema::create('island_seasonal_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('island_id')->constrained()->cascadeOnDelete();
            $table->string('label', 60);
            $table->date('date_from');
            $table->date('date_to');
            $table->decimal('price_night', 12, 2);
            $table->index(['island_id', 'date_from', 'date_to']);
        });

        Schema::create('scam_alerts', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->text('body');
            $table->boolean('is_published')->default(false)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scam_alerts');
        Schema::dropIfExists('island_seasonal_prices');
        Schema::dropIfExists('callback_requests');
        Schema::table('enquiries', fn (Blueprint $t) => $t->dropColumn(['chased_at', 'escalated_at']));
        Schema::table('islands', fn (Blueprint $t) => $t->dropColumn(['site_visited_on', 'guest_info', 'rent_price_month']));
    }
};
