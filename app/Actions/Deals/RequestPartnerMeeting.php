<?php

namespace App\Actions\Deals;

use App\Models\Deal;
use App\Models\DealMessage;
use App\Models\Provider;
use App\Models\Task;
use App\Models\User;
use App\Notifications\PartnerMeetingRequested;
use App\Settings\SiteSettings;
use App\Support\Agent\AgentLog;
use App\Support\DealRoom;
use App\Support\PartnerMatch;
use Illuminate\Support\Facades\Notification;
use RuntimeException;

/**
 * The buyer asks to meet one of the partner firms the owner approved: the firm joins the deal's private chat, gets an email,
 * and the owner gets a task and an alert. The firm confirms everything legal itself; the site gives no legal advice.
 */
class RequestPartnerMeeting
{
    public function __construct(private SiteSettings $site) {}

    public function __invoke(Deal $deal, User $buyer, int $providerId): Provider
    {
        if (DealRoom::roleFor($buyer, $deal) !== 'buyer') {
            throw new RuntimeException('Only the buyer in this deal can ask for a meeting.');
        }
        if ($deal->provider_id && $deal->provider_id !== $providerId) {
            throw new RuntimeException('A partner firm is already in this chat. Write to them here.');
        }
        $match = PartnerMatch::forDeal($deal, true)->first(fn (array $m) => $m['provider']->id === $providerId);
        if (! $match) {
            throw new RuntimeException('Choose one of the firms shown for this island.');
        }
        $provider = $match['provider'];
        if ($deal->meeting_requested_at && $deal->provider_id === $providerId) {
            return $provider;
        }
        $deal->update(['provider_id' => $provider->id, 'meeting_requested_at' => now()]);
        $message = DealMessage::create(['deal_id' => $deal->id, 'user_id' => null, 'role' => 'admin',
            'body' => 'The buyer asked to meet '.$provider->name.'. They join this chat to arrange it. The Unique Island gives no legal advice: '.$provider->name.' confirms what applies to this deal.']);
        PostDealMessage::fileInInbox($deal, $message);
        AgentLog::record('meeting_requested', $deal, ['firm' => $provider->name]);
        Task::create(['title' => 'Buyer in deal #'.$deal->id.' asked to meet '.$provider->name.'. Look in Admin, Inbox, Deal chats.', 'due_on' => today(), 'deal_id' => $deal->id]);
        $provider->user?->notify(new PartnerMeetingRequested($deal, false));
        if ($to = config('agent.alert_email') ?: $this->site->contact_email) {
            Notification::route('mail', $to)->notify(new PartnerMeetingRequested($deal, true, $provider->name));
        }

        return $provider;
    }
}
