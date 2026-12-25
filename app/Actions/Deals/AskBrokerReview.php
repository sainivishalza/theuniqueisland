<?php

namespace App\Actions\Deals;

use App\Models\Deal;
use App\Notifications\BrokerReviewRequest;
use App\Settings\PanelSettings;
use Illuminate\Support\Facades\Notification;

/** Emails the buyer of a closed deal once, asking for a review of the broker or owner. Returns whether a request went out. */
class AskBrokerReview
{
    public function __invoke(Deal $deal): bool
    {
        if (! app(PanelSettings::class)->broker_reviews || $deal->stage !== 'closed' || $deal->review_asked_at || ! $deal->host_id || ! filter_var($deal->buyer_email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        Notification::route('mail', $deal->buyer_email)->notify(new BrokerReviewRequest($deal));
        $deal->forceFill(['review_asked_at' => now()])->save();

        return true;
    }
}
