<?php

namespace App\Actions\Deals;

use App\Models\Conversation;
use App\Models\Deal;
use App\Models\DealMessage;
use App\Models\User;
use App\Notifications\DealMessageWaiting;
use App\Support\DealRoom;
use Illuminate\Auth\Access\AuthorizationException;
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

    public function __invoke(Deal $deal, User $by, string $body): DealMessage
    {
        $role = DealRoom::roleFor($by, $deal);
        if (! $role) {
            throw new AuthorizationException('You are not part of this deal.');
        }
        $body = trim($body);
        if ($body === '' || mb_strlen($body) > 3000) {
            throw new RuntimeException('Write a message of up to 3,000 characters.');
        }
        $key = 'deal-messages:'.$by->id;
        if ($role !== 'admin' && RateLimiter::tooManyAttempts($key, self::PER_HOUR)) {
            throw new RuntimeException('You have sent many messages in the last hour. Please wait a little.');
        }
        RateLimiter::hit($key, 3600);

        $message = DB::transaction(function () use ($deal, $by, $role, $body) {
            $message = DealMessage::create(['deal_id' => $deal->id, 'user_id' => $by->id, 'role' => $role, 'body' => $body]);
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
