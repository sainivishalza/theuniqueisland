<?php

namespace App\Actions\Deals;

use App\Models\Conversation;
use App\Models\Deal;
use App\Models\DealMessage;
use App\Models\User;
use App\Notifications\DealMessageWaiting;
use App\Support\DealRoom;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use RuntimeException;

/** Posts one message in a deal's chat, used by every panel and by Admin, Inbox. */
class PostDealMessage
{
    /** Most messages one person may post in all deal chats in an hour. */
    public const PER_HOUR = 40;

    /** Files a buyer, firm or our team may share in a deal chat: documents and photos, kept private. */
    public const FILE_TYPES = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx', 'xls', 'xlsx'];

    public const FILE_KB = 10240;

    public function __invoke(Deal $deal, User $by, string $body, ?UploadedFile $file = null): DealMessage
    {
        $role = DealRoom::roleFor($by, $deal);
        if (! $role) {
            throw new AuthorizationException('You are not part of this deal.');
        }
        $body = trim($body);
        if ($body === '' && $file) {
            $body = 'Shared a file.';
        }
        if ($file && (! in_array(strtolower($file->getClientOriginalExtension()), self::FILE_TYPES, true) || $file->getSize() > self::FILE_KB * 1024)) {
            throw new RuntimeException('Share a PDF, Word, Excel or photo file of up to 10 MB.');
        }
        if ($body === '' || mb_strlen($body) > 3000) {
            throw new RuntimeException('Write a message of up to 3,000 characters.');
        }
        $key = 'deal-messages:'.$by->id;
        if ($role !== 'admin' && RateLimiter::tooManyAttempts($key, self::PER_HOUR)) {
            throw new RuntimeException('You have sent many messages in the last hour. Please wait a little.');
        }
        RateLimiter::hit($key, 3600);

        $stored = $file ? ['attachment_path' => $file->store('deal-files/'.$deal->id, 'local'), 'attachment_name' => Str::limit(basename($file->getClientOriginalName()), 180, ''), 'attachment_size' => $file->getSize()] : [];
        $message = DB::transaction(function () use ($deal, $by, $role, $body, $stored) {
            $message = DealMessage::create(['deal_id' => $deal->id, 'user_id' => $by->id, 'role' => $role, 'body' => $body] + $stored);
            DB::table('deal_reads')->upsert([['deal_id' => $deal->id, 'user_id' => $by->id, 'read_at' => now()]], ['deal_id', 'user_id'], ['read_at']);
            self::fileInInbox($deal, $message);

            return $message;
        });
        $this->notifyAway($deal, $message);

        return $message;
    }

    /** Admin, Inbox keeps one "Deal chats" conversation per deal, unread for our team when someone else writes. */
    public static function fileInInbox(Deal $deal, DealMessage $message): void
    {
        $deal->loadMissing('island');
        $title = 'Deal #'.$deal->id.': '.($deal->buyer_name ?: 'buyer').($deal->island ? ' · '.$deal->island->getTranslation('title', 'en') : '');
        Conversation::record('deal', 'deal:'.$deal->id, Str::limit($title, 160, ''), DealMessage::ROLES[$message->role].': '.$message->body, $message->created_at, $message->role !== 'admin');
    }

    /** Members who are not looking at the chat get one email with a link, at most once an hour per deal, unless they blocked the sender. */
    private function notifyAway(Deal $deal, DealMessage $message): void
    {
        foreach (DealRoom::members($deal) as $role => $user) {
            if ($user->id === $message->user_id || DB::table('deal_blocks')->where(['deal_id' => $deal->id, 'user_id' => $user->id, 'blocked_user_id' => $message->user_id])->exists()) {
                continue;
            }
            $seen = DB::table('deal_reads')->where(['deal_id' => $deal->id, 'user_id' => $user->id])->value('read_at');
            if ($seen && now()->diffInMinutes($seen, true) < 5) {
                continue; // they have the chat open
            }
            if (Cache::add('deal-mail:'.$deal->id.':'.$user->id, true, 3600)) {
                $user->notify(new DealMessageWaiting($deal, DealMessage::ROLES[$message->role]));
            }
        }
    }
}
