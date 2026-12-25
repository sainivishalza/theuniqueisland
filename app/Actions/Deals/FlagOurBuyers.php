<?php

namespace App\Actions\Deals;

use App\Models\Deal;
use App\Models\Island;
use App\Models\Task;
use App\Notifications\OurBuyerListingChanged;
use App\Settings\SiteSettings;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/** A listing left the site while deals were still open on it: one task per deal, and one email to the owner. */
class FlagOurBuyers
{
    public function __construct(private SiteSettings $site) {}

    public function __invoke(Island $island): void
    {
        $deals = Deal::where('island_id', $island->id)->whereNotIn('stage', ['closed', 'lost'])->get();
        foreach ($deals as $deal) {
            Task::firstOrCreate(['deal_id' => $deal->id, 'done_at' => null, 'title' => Str::limit('Listing is now '.$island->status.': did '.$deal->buyer_name.' buy it? (deal #'.$deal->id.')', 200, '')], ['due_on' => today(), 'host_id' => $deal->host_id]);
        }
        $to = config('agent.alert_email') ?: $this->site->contact_email;
        if ($deals->isNotEmpty() && $to) {
            Notification::route('mail', $to)->notify(new OurBuyerListingChanged($island, $deals->pluck('buyer_name')->implode(', ')));
        }
    }
}
