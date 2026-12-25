<?php

namespace App\Actions\Deals;

use App\Actions\Alerts\HotBuyerAlert;
use App\Models\CallbackRequest;
use App\Models\Deal;
use App\Models\DealMessage;
use App\Models\Island;
use App\Models\Task;
use App\Notifications\CallbackRequested;
use App\Settings\SiteSettings;
use App\Support\Agent\AgentLog;
use App\Support\Slots;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

/**
 * A visitor books a video call or a visit from an island page.
 *
 * Interface: `(island, data) -> CallbackRequest`, data = name, email, phone, mode (video|visit), slot (a key of Slots::open()), visit_on (visit only), note.
 * It is stored as a call-back tied to the island; the call slot is taken so nobody else gets it. When the buyer already has an open deal on
 * this island it joins that deal: the deal chat gets a note, the deal moves to Viewing. The owner gets a task for today and a hot buyer alert.
 * Nothing is confirmed to the buyer: the owner calls them. No money is ever asked for.
 */
class BookViewing
{
    public function __construct(private SiteSettings $site, private HotBuyerAlert $hotBuyer) {}

    /** @param array{name: string, email: string, phone: string, mode: string, slot: string, visit_on?: ?string, note?: ?string} $data */
    public function __invoke(Island $island, array $data): CallbackRequest
    {
        $title = $island->getTranslation('title', 'en');
        $visit = $data['mode'] === 'visit';
        $visitOn = $visit && filled($data['visit_on'] ?? null) ? Carbon::parse($data['visit_on'])->toDateString() : null;
        $when = Slots::open()[$data['slot']] ?? $data['slot'];
        $deal = Deal::where('island_id', $island->id)->whereRaw('lower(buyer_email) = ?', [mb_strtolower($data['email'])])
            ->whereNotIn('stage', ['closed', 'lost'])->latest('id')->first();

        $callback = CallbackRequest::create([
            'island_id' => $island->id, 'deal_id' => $deal?->id, 'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'],
            'topic' => $visit ? 'trip' : 'walkthrough', 'slot' => $data['slot'], 'preferred_time' => $when, 'visit_on' => $visitOn,
            'message' => ($visit ? 'Would like to visit '.$title.($visitOn ? ' on '.Carbon::parse($visitOn)->toFormattedDateString() : '').', with a call first to plan it.' : 'Would like a live video call about '.$title.'.')
                .(filled($data['note'] ?? null) ? "\n\n".mb_substr(trim((string) $data['note']), 0, 1000) : ''),
        ]);

        if ($deal) {
            $deal->update(['viewing_requested_at' => now(), 'viewing_options' => array_values(array_filter([$visitOn, substr($data['slot'], 0, 10)])), 'viewing_mode' => $visit ? 'visit' : 'video']);
            $message = DealMessage::create(['deal_id' => $deal->id, 'user_id' => null, 'role' => 'admin', 'body' => 'The buyer booked '.($visit ? 'a call to plan a visit'.($visitOn ? ' on '.Carbon::parse($visitOn)->toFormattedDateString() : '') : 'a live video call').' for '.$when.' from the island page. Our team calls to confirm. Nothing is booked with the broker yet.']);
            PostDealMessage::fileInInbox($deal, $message);
            $deal->moveForwardTo('viewing', 'The buyer booked a viewing on the island page.');
            AgentLog::record('viewing_requested', $deal, ['mode' => $visit ? 'visit' : 'video', 'from' => 'island page']);
        }

        Task::create(['title' => 'Call '.$data['name'].' at '.$when.' about '.($visit ? 'visiting ' : 'a video call on ').$title.($deal ? ' (deal #'.$deal->id.')' : ''), 'due_on' => today(), 'deal_id' => $deal?->id]);

        if (! $this->hotBuyer->callback($callback) && $this->site->contact_email) {
            Notification::route('mail', $this->site->contact_email)->notify(new CallbackRequested($callback));
        }

        return $callback;
    }
}
