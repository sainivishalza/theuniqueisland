<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        // A partner firm's login, once the owner invites it.
        Schema::table('providers', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
        });
        // The partner firm working on a deal, chosen by the owner.
        Schema::table('deals', function (Blueprint $table) {
            $table->foreignId('provider_id')->nullable()->constrained()->nullOnDelete();
        });
        // One private chat per deal: the buyer, the host or broker, the partner firm and our team.
        Schema::create('deal_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('role', 8); // buyer | host | partner | admin
            $table->text('body');
            $table->timestamp('reported_at')->nullable();
            $table->timestamps();
            $table->index(['deal_id', 'id']);
        });
        Schema::create('deal_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('read_at');
            $table->unique(['deal_id', 'user_id']);
        });
        // Someone in a deal chat who no longer wants to see another member's messages there. Our team still sees everything.
        Schema::create('deal_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('blocked_user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['deal_id', 'user_id', 'blocked_user_id']);
        });

        Role::findOrCreate('partner', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('deal_blocks');
        Schema::dropIfExists('deal_reads');
        Schema::dropIfExists('deal_messages');
        Schema::table('deals', fn (Blueprint $table) => $table->dropConstrainedForeignId('provider_id'));
        Schema::table('providers', fn (Blueprint $table) => $table->dropConstrainedForeignId('user_id'));
    }
};
