<?php

use App\Models\MailMessage;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Who each email is with and what about, so Brokers, Mail can show one chat per person and subject. */
    public function up(): void
    {
        Schema::table('mail_messages', function (Blueprint $table) {
            $table->string('person', 160)->nullable();
            $table->string('topic', 160)->default('');
            $table->boolean('auto')->default(false);
            $table->index(['person', 'topic']);
        });
        MailMessage::query()->chunkById(200, fn ($messages) => $messages->each(fn (MailMessage $m) => $m->forceFill([
            'person' => MailMessage::personOf($m), 'topic' => MailMessage::topicOf((string) $m->subject),
        ])->saveQuietly()));
    }

    public function down(): void
    {
        Schema::table('mail_messages', function (Blueprint $table) {
            $table->dropIndex(['person', 'topic']);
            $table->dropColumn(['person', 'topic', 'auto']);
        });
    }
};
