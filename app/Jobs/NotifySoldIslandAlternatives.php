<?php

namespace App\Jobs;

use App\Models\Deal;
use App\Models\Enquiry;
use App\Models\Island;
use App\Notifications\IslandSoldAlternatives;
use App\Support\Currency;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * When an island is sold, the people still waiting on it hear about up to three similar islands for sale.
 * Only people who asked for such emails: those who saved it with price alerts on, and those who ticked "one follow-up" on their enquiry.
 * The buyer of a closed deal on the island, and anyone already written to about it, get nothing. Switch: Admin, AI agent, Helpers.
 */
class NotifySoldIslandAlternatives implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $islandId) {}

    public function handle(): void
    {
        $island = Island::find($this->islandId);
        if (! $island || $island->status !== 'sold' || ! config('agent.sold_alternatives', true)) {
            return;
        }
        $similar = self::similar($island);
        if ($similar->isEmpty()) {
            return;
        }
        $buyers = Deal::where('island_id', $island->id)->where('stage', 'closed')->pluck('buyer_email')->filter()->map(fn ($e) => Str::lower($e))->all();
        $sent = [];

        $island->favouritedBy()->where('users.price_alerts', true)->get()->each(function ($user) use ($island, $similar, $buyers, &$sent) {
            $email = Str::lower($user->email);
            if (! in_array($email, [...$buyers, ...$sent], true)) {
                $user->notify(new IslandSoldAlternatives($island, $similar));
                $sent[] = $email;
            }
        });
        Enquiry::where('island_id', $island->id)->where('follow_up_consent', true)->whereIn('type', ['buy', 'offer', 'general'])->where('status', '!=', 'flagged')->get()
            ->each(function (Enquiry $enquiry) use ($island, $similar, $buyers, &$sent) {
                $email = Str::lower($enquiry->email);
                if (! in_array($email, [...$buyers, ...$sent], true)) {
                    Notification::route('mail', $enquiry->email)->notify(new IslandSoldAlternatives($island, $similar));
                    $sent[] = $email;
                }
            });
    }

    /** Up to three live islands for sale, in the same country first, priced from half to twice the sold one when it had a price. @return Collection<int, Island> */
    public static function similar(Island $island): Collection
    {
        $usd = (float) $island->sale_price > 0 ? Currency::convert((float) $island->sale_price, (string) ($island->sale_currency ?: 'USD'), 'USD') : null;
        $pool = Island::live()->where('id', '!=', $island->id)->whereIn('listing_type', ['sale', 'both'])->where('sale_price', '>', 0)->where('is_demo', false)->get();
        $fits = $pool->filter(function (Island $other) use ($usd) {
            if ($usd === null) {
                return true;
            }
            $price = Currency::convert((float) $other->sale_price, (string) ($other->sale_currency ?: 'USD'), 'USD');

            return $price >= $usd / 2 && $price <= $usd * 2;
        });

        return $fits->sortBy(fn (Island $other) => [$other->country_code === $island->country_code ? 0 : 1, -$other->published_at?->timestamp])->take(3)->values();
    }
}
