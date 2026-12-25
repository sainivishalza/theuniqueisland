<?php

namespace App\Actions\Deals;

use App\Models\Deal;
use App\Models\EmailPreference;
use App\Notifications\BuyerNote;
use App\Settings\PanelSettings;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

/** Tells the buyer, in one short email, that their purchase moved to a new stage, with their private deal page. Off unless switched on in System, Panels. */
class SendDealUpdate
{
    public const SAY = [
        'viewing' => 'Your viewing is being arranged. We will confirm the time with you.',
        'offer' => 'Your offer is with the seller. We will tell you as soon as they answer.',
        'contract' => 'You and the seller are at the contract stage. Your lawyer checks every document before anything is signed.',
        'closed' => 'Your purchase is complete. Congratulations on your island.',
    ];

    public function __invoke(Deal $deal): bool
    {
        if (! app(PanelSettings::class)->deal_stage_emails || ! isset(self::SAY[$deal->stage]) || ! filter_var($deal->buyer_email, FILTER_VALIDATE_EMAIL) || ! EmailPreference::allows($deal->buyer_email, 'deal_updates')) {
            return false;
        }
        $island = $deal->island?->getTranslation('title', 'en');
        Notification::route('mail', $deal->buyer_email)->notify(new BuyerNote($deal->buyer_email, 'Update on '.($island ?: 'your island'), 'Hello '.($deal->buyer_name ?: 'there'),
            [self::SAY[$deal->stage], 'We never ask you to pay anything through this site. Pay only through your own lawyer.'], 'See your deal page', URL::temporarySignedRoute('deal.status', now()->addDays(60), ['deal' => $deal->id])));

        return true;
    }
}
