<?php

namespace App\Actions\Alerts;

use App\Models\CallbackRequest;
use App\Models\Deal;
use App\Models\Enquiry;
use App\Notifications\HotBuyerFound;
use App\Settings\SiteSettings;
use App\Support\LeadScore;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

/**
 * Emails the owner the moment a serious buyer shows up, so they can phone while the buyer is still keen.
 *
 * Interface: `enquiry(enquiry)`, `callback(callbackRequest)`, `deal(deal)`. Each returns whether an alert went out.
 * An enquiry alerts when it is an offer or its lead score reaches the setting (Admin, AI agent, Hot buyer alerts); a call-back or a
 * viewing about buying, a consultation, a walkthrough or a trip always alerts; a deal alerts when it reaches the offer or contract stage.
 * The same thing never alerts twice. Reports about a listing and messages the scam screen holds never alert.
 */
class HotBuyerAlert
{
    public const CALL_TOPICS = ['buying', 'renting', 'consultation', 'walkthrough', 'trip'];

    public function __construct(private SiteSettings $site, private LeadScore $score) {}

    public function enquiry(Enquiry $enquiry): bool
    {
        if ($enquiry->type === 'report' || $enquiry->status === 'flagged') {
            return false;
        }
        $points = $this->score->score($enquiry);
        if ($enquiry->type !== 'offer' && $points < (int) config('agent.hot_buyer_min_score', 3)) {
            return false;
        }
        $island = $enquiry->island;
        $kind = ['buy' => 'to buy', 'rent' => 'to rent'][$enquiry->type] ?? 'a question';
        $what = $enquiry->type === 'offer'
            ? 'made an offer of '.$enquiry->offer_currency.' '.number_format((float) $enquiry->offer_amount).' on '.$island?->title
            : 'asked about '.$island?->title.' ('.$points.' points, '.$kind.')';

        return $this->send('enquiry:'.$enquiry->id, $enquiry->name, $enquiry->phone, $enquiry->email, $what, $enquiry->message, url('/admin/enquiries'));
    }

    public function callback(CallbackRequest $callback): bool
    {
        if ($callback->status === 'spam' || ! in_array($callback->topic, self::CALL_TOPICS, true)) {
            return false;
        }
        $what = $callback->island
            ? ($callback->topic === 'trip' ? 'booked a visit to '.$callback->island->title.($callback->visit_on ? ' on '.$callback->visit_on->toFormattedDateString() : '') : 'booked a video call about '.$callback->island->title)
            : 'asked you to call about: '.(CallbackRequest::TOPICS[$callback->topic] ?? $callback->topic);
        $when = $callback->preferred_time ? ' Time they picked: '.$callback->preferred_time.'.' : '';

        return $this->send('callback:'.$callback->id, $callback->name, $callback->phone, $callback->email, $what.'.'.$when, $callback->message, url('/admin/callback-requests'));
    }

    public function deal(Deal $deal): bool
    {
        if (! in_array($deal->stage, ['offer', 'contract'], true)) {
            return false;
        }
        $deal->loadMissing('island', 'enquiry');
        $what = 'reached the '.Deal::STAGES[$deal->stage].' stage on '.$deal->island?->title.($deal->buyer_score ? ' (buyer score '.$deal->buyer_score.')' : '').'.'
            .($deal->needsAgreement() ? ' The broker has not accepted the commission agreement yet: get it accepted before the deal goes further.' : '');

        return $this->send('deal:'.$deal->id.':'.$deal->stage, (string) $deal->buyer_name, $deal->enquiry?->phone, $deal->buyer_email, $what, null, url('/admin/deals/'.$deal->id.'/edit'));
    }

    private function send(string $key, string $name, ?string $phone, ?string $email, string $what, ?string $message, string $link): bool
    {
        $to = config('agent.alert_email') ?: $this->site->contact_email;
        if (! config('agent.hot_buyer_alerts', true) || ! $to || ! Cache::add('hot-buyer:'.$key, true, now()->addDays(30))) {
            return false;
        }
        Notification::route('mail', $to)->notify(new HotBuyerFound($name, $phone, $email, $what, $message, $link));

        return true;
    }
}
