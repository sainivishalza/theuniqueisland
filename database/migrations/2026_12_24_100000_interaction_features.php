<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('island_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('island_id')->constrained()->cascadeOnDelete();
            $table->string('asker_name', 80)->nullable();
            $table->text('question');
            $table->text('answer')->nullable();
            $table->string('status', 12)->default('pending')->index(); // pending (waiting for the host) | published | hidden
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();
        });

        Schema::create('shortlists', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();
            $table->json('slugs');
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('referral_code', 10)->nullable()->unique();
        });

        Schema::table('hosts', function (Blueprint $table) {
            $table->foreignId('referred_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('hosts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('referred_by');
        });
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('referral_code'));
        Schema::dropIfExists('shortlists');
        Schema::dropIfExists('island_questions');
    }
};
