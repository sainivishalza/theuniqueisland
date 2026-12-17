<?php

namespace App\Jobs;

use App\Models\Island;
use App\Notifications\PriceDropped;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Emails people who saved an island when its asking price goes down by at least 1%.
 * One email per person per island per week, and only to people who left price alerts on (default on, switchable on the favourites page).
 */
class NotifyPriceDrop implements ShouldQueue
{
    use Queueable;

    public const MIN_DROP = 0.01;

    public function __construct(public int $islandId, public float $oldPrice, public float $newPrice) {}

    public function handle(): void
    {
        $island = Island::live()->find($this->islandId);

        if (! $island || $this->oldPrice <= 0 || ($this->oldPrice - $this->newPrice) / $this->oldPrice < self::MIN_DROP) {
            return;
        }

        $island->favouritedBy()->where('users.price_alerts', true)
            ->where(fn ($q) => $q->whereNull('favourites.price_alerted_at')->orWhere('favourites.price_alerted_at', '<', now()->subDays(7)))
            ->get()->each(function ($user) use ($island) {
                $user->notify(new PriceDropped($island, $this->oldPrice, $this->newPrice));
                $island->favouritedBy()->updateExistingPivot($user->id, ['price_alerted_at' => now()]);
            });
    }
}
