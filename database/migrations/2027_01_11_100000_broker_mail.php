<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mail_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('host_id')->nullable()->constrained()->nullOnDelete();
            $table->string('direction', 3)->index(); // in | out
            $table->string('email', 160)->index(); // the other side
            $table->string('name', 160)->nullable();
            $table->string('subject', 255)->default('');
            $table->text('body');
            $table->string('message_id', 191)->nullable()->unique();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('sent_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_messages');
    }
};
