<?php

namespace App\Actions\Deals;

use App\Models\Deal;
use App\Notifications\IntroductionSlip;
use Illuminate\Support\Facades\Notification;

/**
 * The dated note that tells a broker which buyer we introduced to which island. It names the buyer but gives no address or number,
 * so the introduction is on record without handing the buyer over. Sent once per deal.
 */
class SendIntroductionSlip
{
    public function __invoke(Deal $deal): bool
    {
        $email = $deal->host?->user?->email;
        if ($deal->introduced_at || ! $email || ! $deal->island || $deal->host->email_bounced_at) {
            return false;
        }
        $deal->forceFill(['introduced_at' => now()])->save();
        Notification::route('mail', $email)->notify(new IntroductionSlip($deal));

        return true;
    }
}
