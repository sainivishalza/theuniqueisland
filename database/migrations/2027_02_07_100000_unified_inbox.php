<?php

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

        // Existing mail becomes email conversations.
        $rows = DB::table('mail_messages')->whereIn('direction', ['in', 'out'])->where('is_spam', false)
            ->whereNotIn(DB::raw('lower(email)'), array_filter([strtolower((string) config('mail.from.address'))]))
            ->select('email', DB::raw('max(sent_at) as last_at'), DB::raw('max(host_id) as host_id'), DB::raw("sum(case when direction = 'in' and read_at is null then 1 else 0 end) as unread"))
            ->groupBy('email')->get();
        foreach ($rows as $row) {
            $last = DB::table('mail_messages')->where('email', $row->email)->whereIn('direction', ['in', 'out'])->orderByDesc('sent_at')->first();
            DB::table('conversations')->insert([
                'channel' => 'email', 'contact_key' => mb_substr((string) $row->email, 0, 190), 'contact_name' => DB::table('mail_messages')->where('email', $row->email)->whereNotNull('name')->where('name', '!=', '')->value('name'),
                'host_id' => $row->host_id, 'last_preview' => mb_substr((string) ($last->subject ?? ''), 0, 200), 'last_message_at' => $row->last_at, 'unread' => (int) $row->unread,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('channel_messages');
        Schema::dropIfExists('conversations');
    }
};
