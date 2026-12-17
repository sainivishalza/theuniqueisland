<?php

namespace App\Console\Commands;

use App\Models\Island;
use App\Notifications\ListingExpired;
use App\Notifications\ListingExpiring;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('islands:expire')]
#[Description('Warn hosts before a listing expires and take expired listings offline')]
class ExpireListings extends Command
{
    public function handle(): int
    {
        $warnWithin = now()->addDays((int) config('marketplace.expiry_warning_days'));
        $expired = 0;
        $warned = 0;

        // Offline first, so a listing that passed its date is never also sent a "will expire" message.
        Island::where('status', 'live')->whereNotNull('expires_at')->where('expires_at', '<=', now())->with('host.user')->chunkById(200, function ($chunk) use (&$expired) {
            foreach ($chunk as $island) {
                $island->update(['status' => 'expired']);
                $island->host?->user?->notify(new ListingExpired($island));
                $expired++;
            }
        });

        Island::where('status', 'live')->whereNotNull('expires_at')->where('expires_at', '<=', $warnWithin)->whereNull('expiry_warned_at')->with('host.user')->chunkById(200, function ($chunk) use (&$warned) {
            foreach ($chunk as $island) {
                $island->host?->user?->notify(new ListingExpiring($island));
                $island->forceFill(['expiry_warned_at' => now()])->saveQuietly();
                $warned++;
            }
        });

        $this->info("Expired {$expired}, warned {$warned}.");

        return self::SUCCESS;
    }
}
