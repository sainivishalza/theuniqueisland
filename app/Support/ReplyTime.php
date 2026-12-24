<?php

namespace App\Support;

use App\Models\MailMessage;
use Illuminate\Support\Carbon;

/** How long buyers and brokers waited for our reply: the time from each email that came in to our next email to the same address. */
class ReplyTime
{
    /** @return array{hours: float|null, answered: int, waiting: int} for emails received in the last $days days */
    public static function recent(int $days = 7): array
    {
        $in = MailMessage::notFromSite()->where('direction', 'in')->where('is_spam', false)->where('sent_at', '>=', now()->subDays($days))->orderBy('sent_at')->get(['id', 'email', 'sent_at']);
        $out = MailMessage::where('direction', 'out')->whereIn('email', $in->pluck('email')->unique())->where('sent_at', '>=', now()->subDays($days))->orderBy('sent_at')->get(['email', 'sent_at'])->groupBy('email');
        $waits = [];
        $waiting = 0;
        foreach ($in as $message) {
            $reply = $out->get($message->email)?->first(fn ($o) => Carbon::parse($o->sent_at)->gt($message->sent_at));
            $reply ? $waits[] = Carbon::parse($message->sent_at)->diffInMinutes($reply->sent_at, true) / 60 : $waiting++;
        }

        return ['hours' => $waits ? round(array_sum($waits) / count($waits), 1) : null, 'answered' => count($waits), 'waiting' => $waiting];
    }

    public static function line(int $days = 7): string
    {
        $r = self::recent($days);

        return $r['hours'] === null ? "No emails answered in the last {$days} days." : "Average reply time: {$r['hours']} hours over {$r['answered']} answered emails ({$r['waiting']} still waiting).";
    }
}
