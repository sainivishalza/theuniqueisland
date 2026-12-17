<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('slug', 60)->unique();
            $table->decimal('price', 10, 2)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->unsignedInteger('period_days')->default(0);        // 0 = never ends
            $table->unsignedInteger('max_islands')->nullable();         // null = unlimited
            $table->boolean('featured')->default(false);               // islands of hosts on this plan are shown first and badged
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);                // inactive plans cannot be requested
            $table->boolean('is_default')->default(false);             // the plan everyone has until they get another (cannot be deleted)
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        DB::table('plans')->insert(['name' => 'Free', 'slug' => 'free', 'price' => 0, 'currency' => 'USD', 'period_days' => 0, 'max_islands' => 3, 'featured' => false,
            'description' => 'List up to 3 islands for free.', 'is_active' => true, 'is_default' => true, 'sort' => 0, 'created_at' => now(), 'updated_at' => now()]);

        Schema::table('hosts', function (Blueprint $table) {
            $table->foreignId('plan_id')->nullable()->constrained('plans')->nullOnDelete();
            $table->timestamp('plan_ends_at')->nullable();
            $table->timestamp('plan_warned_at')->nullable();
        });

        Schema::create('plan_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('host_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained()->cascadeOnDelete();
            $table->string('status', 12)->default('pending')->index(); // pending | activated | declined
            $table->text('note')->nullable();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_requests');
        Schema::table('hosts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('plan_id');
            $table->dropColumn(['plan_ends_at', 'plan_warned_at']);
        });
        Schema::dropIfExists('plans');
    }
};
