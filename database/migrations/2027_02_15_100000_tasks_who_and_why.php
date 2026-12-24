<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** A task says who it is about and why, and links to their chat. Tasks already made from chats get the link too. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('conversation_id')->nullable()->after('host_id')->constrained()->nullOnDelete();
            $table->text('note')->nullable()->after('title');
        });

        foreach (DB::table('agent_drafts')->where('status', 'handed_off')->whereNotNull('handoff_reason')->get() as $draft) {
            $conversation = $draft->conversation_id
                ?? ($draft->source_type === 'chat' ? DB::table('conversations')->where('channel', 'site')->where('contact_key', 'chat:'.$draft->source_id)->value('id') : null);
            $who = DB::table('conversations')->where('id', $conversation)->value('contact_name') ?: $draft->to_email ?: 'a website visitor';
            DB::table('tasks')->whereNull('note')->where('title', 'like', 'Reply yourself to %')
                ->where('title', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], Str::limit($draft->handoff_reason, 60, '')).'%')
                ->update(['conversation_id' => $conversation, 'note' => $draft->handoff_reason, 'title' => Str::limit('Reply to '.$who, 200, '')]);
        }
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('conversation_id');
            $table->dropColumn('note');
        });
    }
};
