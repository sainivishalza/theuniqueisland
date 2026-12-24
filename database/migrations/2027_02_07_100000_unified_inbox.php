<?php

use App\Models\Conversation;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per person per channel. A reply always goes back on the channel the conversation belongs to.
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 10); // email | whatsapp | facebook | instagram
            $table->string('contact_key', 190); // email address, phone number or the platform's id for the person
            $table->string('contact_name', 160)->nullable();
            $table->foreignId('host_id')->nullable()->constrained()->nullOnDelete();
            $table->string('last_preview', 200)->nullable();
            $table->timestamp('last_message_at')->nullable()->index();
            $table->unsignedInteger('unread')->default(0);
            $table->timestamps();
            $table->unique(['channel', 'contact_key']);
        });
        // Messages of the channels other than email (email stays in mail_messages).
        Schema::create('channel_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->string('direction', 4); // in | out
            $table->string('kind', 8)->default('message'); // message | comment
            $table->text('body');
            $table->string('external_id', 190)->nullable()->unique();
            $table->timestamp('sent_at');
            $table->timestamps();
        });

        // Existing mail becomes email conversations, by the same rules as new mail (junk and the site's own notices stay out).
        DB::table('mail_messages')->select('email')->distinct()->orderBy('email')->pluck('email')
            ->each(fn ($email) => Conversation::syncEmail((string) $email));
    }

    public function down(): void
    {
        Schema::dropIfExists('channel_messages');
        Schema::dropIfExists('conversations');
    }
};
