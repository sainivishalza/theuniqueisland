<?php

namespace App\Actions\Deals;

use App\Models\Deal;
use App\Models\DealMessage;
use App\Models\Task;
use App\Models\User;
use App\Notifications\ViewingRequested;
use App\Settings\SiteSettings;
use App\Support\Agent\AgentLog;
use App\Support\DealRoom;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use RuntimeException;

/**
 * The buyer offers up to three dates for a visit or a video call. Nothing is booked: the owner gets a task and an alert, and confirms
 * the visit with the broker in the deal chat. The deal moves to Viewing.
 */
class RequestViewing
{
    public const MODES = ['visit' => 'Visit the island', 'video' => 'Live video call'];

    public function __construct(private SiteSettings $site) {}

    /** @param array<int, string> $dates */
    public function __invoke(Deal $deal, User $buyer, array $dates, string $mode, ?string $note = null): void
    {
        if (! config('agent.viewing_booking', true)) {
            throw new RuntimeException('Viewing requests are switched off. Write in the chat instead.');
        }
        if (DealRoom::roleFor($buyer, $deal) !== 'buyer') {
            throw new RuntimeException('Only the buyer in this deal can ask for a viewing.');
        }
        $dates = collect($dates)->filter()->map(fn ($d) => Carbon::parse($d)->toDateString())->filter(fn ($d) => $d > today()->toDateString())->unique()->take(3)->values()->all();
        if ($dates === [] || ! array_key_exists($mode, self::MODES)) {
            throw new RuntimeException('Choose at least one future date and how you would like to see the island.');
        }
        $deal->update(['viewing_requested_at' => now(), 'viewing_options' => $dates, 'viewing_mode' => $mode]);
        $text = 'The buyer would like to '.($mode === 'visit' ? 'visit the island' : 'see the island on a live video call').' on: '.implode(', ', array_map(fn ($d) => Carbon::parse($d)->toFormattedDateString(), $dates)).'.'
            .(filled($note) ? ' Note from the buyer: '.mb_substr(trim((string) $note), 0, 300) : '').' Our team confirms the date with the broker here. Nothing is booked yet.';
        $message = DealMessage::create(['deal_id' => $deal->id, 'user_id' => null, 'role' => 'admin', 'body' => $text]);
        PostDealMessage::fileInInbox($deal, $message);
        $deal->moveForwardTo('viewing', 'The buyer asked for a viewing.');
        AgentLog::record('viewing_requested', $deal, ['mode' => $mode]);
        Task::create(['title' => 'Confirm a viewing for deal #'.$deal->id.' ('.implode(', ', $dates).'). Agree it with the broker in the deal chat.', 'due_on' => today(), 'deal_id' => $deal->id]);
        if ($to = config('agent.alert_email') ?: $this->site->contact_email) {
            Notification::route('mail', $to)->notify(new ViewingRequested($deal, $dates, $mode));
        }
    }
}
