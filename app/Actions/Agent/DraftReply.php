<?php

namespace App\Actions\Agent;

use App\Models\AgentDraft;
use App\Models\ChannelMessage;
use App\Models\Conversation;
use App\Models\Deal;
use App\Models\Enquiry;
use App\Models\Host;
use App\Models\Island;
use App\Models\MailMessage;
use App\Models\OutreachLead;
use App\Models\Task;
use App\Support\Agent\AgentBrain;
use App\Support\Agent\AgentContext;
use App\Support\Agent\AgentLog;
use App\Support\Agent\AgentUnavailable;
use App\Support\Agent\Guardrails;
use App\Support\Agent\ShortMessage;
use App\Support\EnquiryScreening;
use Illuminate\Support\Str;

/**
 * Writes the agent's reply to one received email or enquiry. Nothing is ever sent from here: the reply waits in Admin, Agent.
 *
 * Interface: `forMail(message) -> ?AgentDraft`, `forEnquiry(enquiry) -> ?AgentDraft` (null when there is nothing to do or no AI answered).
 * Hidden inside: what is skipped (junk, the site's own notices, bounces, held enquiries, reports, deals the owner took over),
 * the fixed hand-over rules checked before and after the AI, and the hand-over itself.
 */
class DraftReply
{
    public function __construct(private AgentBrain $brain, private AgentContext $context, private Guardrails $guard, private HandOff $handOff) {}

    public function forMail(MailMessage $message): ?AgentDraft
    {
        $email = Str::lower($message->email);
        if ($message->direction !== 'in' || $message->is_spam || in_array($email, MailMessage::siteAddresses(), true)
            || preg_match('/^(mailer-daemon|postmaster|no-?reply|do-?not-?reply|bounce)/i', $email) || $this->drafted('mail', $message->id)) {
            return null;
        }
        if (! OutreachLead::answersUs($email, (string) $message->body) && $this->isSpam((string) $message->subject."\n".(string) $message->body)) {
            $message->update(['is_spam' => true]);
            AgentLog::record('spam_held', $message);

            return null;
        }
        $host = $message->host;
        $deal = $host ? null : Deal::whereRaw('lower(buyer_email) = ?', [$email])->whereNotIn('stage', ['closed', 'lost'])->latest()->first();
        $thread = MailMessage::where('email', $message->email)->where('id', '<', $message->id)->where('is_spam', false)->latest('id')->limit(6)->get()
            ->reverse()->map(fn (MailMessage $m) => [$m->direction === 'in' ? 'them' : 'us', (string) $m->body])->values()->all();

        return $this->run('mail', $message->id, $email, $message->name, (string) $message->subject, (string) $message->body, $host ? 'broker or owner' : 'buyer or visitor', $deal?->island, $host, $deal, $thread);
    }

    public function forEnquiry(Enquiry $enquiry): ?AgentDraft
    {
        if ($enquiry->type === 'report' || $enquiry->status !== 'new' || ! $enquiry->email || $this->drafted('enquiry', $enquiry->id)) {
            return null;
        }
        $island = $enquiry->island;
        $text = trim(collect([
            'Type: '.$enquiry->type,
            $enquiry->check_in ? 'Dates: '.$enquiry->check_in->toDateString().' to '.$enquiry->check_out?->toDateString() : null,
            $enquiry->guests ? 'Guests: '.$enquiry->guests : null,
            $enquiry->offer_amount ? 'Offer: '.$enquiry->offer_currency.' '.$enquiry->offer_amount : null,
            (string) $enquiry->message,
        ])->filter()->implode("\n"));

        return $this->run('enquiry', $enquiry->id, Str::lower($enquiry->email), $enquiry->name, 'Your enquiry about '.($island?->getTranslation('title', 'en') ?: 'an island'), $text, 'buyer or renter', $island, null, $enquiry->deal, [], $island?->host_id);
    }

    /** A WhatsApp (or later Facebook or Instagram) message: the draft is answered from Admin, Inbox, on the same channel. */
    public function forChannelMessage(ChannelMessage $message): ?AgentDraft
    {
        $conversation = $message->conversation;
        if ($message->direction !== 'in' || ! $conversation || $this->drafted($conversation->channel, $message->id)) {
            return null;
        }
        if (ShortMessage::textless($message->body)) {
            return $this->leaveToPerson($message, $conversation);
        }
        if (ShortMessage::greeting($message->body) && ! $conversation->channelMessages()->where('direction', 'out')->where('sent_at', '>=', now()->subDays(30))->exists()) {
            return $this->greet($message, $conversation);
        }
        if ($this->isSpam($message->body)) {
            AgentDraft::create(['source_type' => $conversation->channel, 'source_id' => $message->id, 'conversation_id' => $conversation->id, 'incoming' => Str::limit($message->body, 20000, ''), 'status' => 'discarded', 'handoff_reason' => 'Held as spam: it looks like a scam or an advert.']);
            AgentLog::record('spam_held', $message);

            return null;
        }
        $thread = $conversation->channelMessages()->where('id', '<', $message->id)->reorder()->latest('id')->limit(6)->get()->reverse()
            ->map(fn (ChannelMessage $m) => [$m->direction === 'in' ? 'them' : 'us', $m->body])->values()->all();
        $label = Conversation::CHANNELS[$conversation->channel] ?? $conversation->channel;
        $draft = $this->run($conversation->channel, $message->id, null, $conversation->contact_name, $label.' message', $message->body, 'buyer or visitor writing on '.$label.' (keep the reply short, like a chat message, and leave out the signature)', null, null, null, $thread);
        $draft?->update(['conversation_id' => $conversation->id]);

        return $draft;
    }

    /** A reel, photo or sticker on its own: no draft and no AI, only one open task for the person. */
    private function leaveToPerson(ChannelMessage $message, Conversation $conversation): AgentDraft
    {
        $draft = AgentDraft::create(['source_type' => $conversation->channel, 'source_id' => $message->id, 'conversation_id' => $conversation->id,
            'incoming' => Str::limit($message->body, 20000, ''), 'status' => 'discarded', 'handoff_reason' => 'No words to answer: left to you as a task.']);
        $answered = $conversation->channelMessages()->where('direction', 'out')->where('sent_at', '>=', $message->sent_at)->exists();
        if (! $answered && ! Task::whereNull('done_at')->where('conversation_id', $conversation->id)->exists()) {
            $what = str_starts_with($message->body, 'Reel: ') ? 'Sent a reel' : 'Sent something without words';
            Task::create(['title' => Str::limit('Reply to '.$conversation->label(), 200, ''), 'note' => $what.', open it.', 'conversation_id' => $conversation->id, 'due_on' => today()]);
        }

        return $draft;
    }

    /** A bare hello gets the same three questions every time; it waits for approval like any draft. */
    private function greet(ChannelMessage $message, Conversation $conversation): AgentDraft
    {
        $base = ['source_type' => $conversation->channel, 'source_id' => $message->id, 'conversation_id' => $conversation->id, 'incoming' => $message->body];
        if (AgentDraft::where('conversation_id', $conversation->id)->where('status', 'draft')->exists()) {
            return AgentDraft::create($base + ['status' => 'discarded', 'handoff_reason' => 'A reply to them is already waiting for you.']);
        }
        $draft = AgentDraft::create($base + ['status' => 'draft', 'intent' => 'general', 'body' => ShortMessage::GREETING_REPLY, 'original_body' => ShortMessage::GREETING_REPLY]);
        AgentLog::record('drafted', $draft, ['source' => $conversation->channel]);

        return $draft;
    }

    private function drafted(string $type, int $id): bool
    {
        return AgentDraft::where('source_type', $type)->where('source_id', $id)->exists();
    }

    private function run(string $type, int $id, ?string $to, ?string $name, string $subject, string $text, string $kind, ?Island $island, ?Host $host, ?Deal $deal, array $thread, ?int $hostId = null): ?AgentDraft
    {
        if (! $this->brain->configured()) {
            return null;
        }
        $base = ['source_type' => $type, 'source_id' => $id, 'deal_id' => $deal?->id, 'host_id' => $host?->id ?? $hostId, 'to_email' => $to,
            'subject' => Str::limit(preg_match('/^re:/i', $subject) ? $subject : 'Re: '.$subject, 250, ''), 'incoming' => Str::limit($text, 20000, '')];

        if ($deal?->agent_paused_at) {
            return AgentDraft::create($base + ['status' => 'discarded', 'handoff_reason' => 'You took over this deal, so the agent left it to you.']);
        }
        if ($reason = $this->guard->handOffReason($subject."\n".$text, $deal)) {
            return $this->handOver($base + ['status' => 'handed_off', 'handoff_reason' => $reason]);
        }
        try {
            $answer = $this->brain->answer(AgentContext::system().AgentContext::ownerExamples(), [['role' => 'user', 'content' => $this->context->prompt($kind, $name, $subject, $text, $island, $host, $deal, $thread)]]);
        } catch (AgentUnavailable) {
            return null; // tried again on the next run
        }
        $base += ['intent' => $answer->intent, 'body' => $answer->reply ?: null, 'model' => Str::limit($answer->model, 60, ''), 'input_tokens' => $answer->inputTokens, 'output_tokens' => $answer->outputTokens];

        if ($answer->handoff) {
            return $this->handOver($base + ['status' => 'handed_off', 'handoff_reason' => Str::limit($answer->handoffReason ?: 'The agent was not sure how to answer.', 500, '')]);
        }
        if ($answer->intent === 'not_for_us') {
            return AgentDraft::create($base + ['status' => 'discarded', 'handoff_reason' => 'Not a message that needs a reply.']);
        }
        if ($problems = $this->guard->problems($answer->reply, AgentContext::amounts($island))) {
            return $this->handOver($base + ['status' => 'handed_off', 'handoff_reason' => Str::limit('The draft broke a rule: '.implode('; ', $problems).'.', 500, '')]);
        }

        $this->trackStage($deal, $answer->intent);
        $draft = AgentDraft::create($base + ['status' => 'draft', 'original_body' => $base['body']]);
        AgentLog::record('drafted', $draft, ['source' => $type]);

        return $draft;
    }

    private function handOver(array $attributes): AgentDraft
    {
        $draft = AgentDraft::create($attributes);
        ($this->handOff)($draft);
        AgentLog::record('handed_off', $draft, ['source' => $draft->source_type]);
        $this->trackStage($draft->deal, (string) $draft->intent ?: (preg_match('/\b(offer|counter-?offer)\b/i', (string) $draft->incoming) ? 'offer' : ''));

        return $draft;
    }

    /** A buyer asking for a viewing, or making an offer, moves the deal forward on its own (never back). */
    private function trackStage(?Deal $deal, string $intent): void
    {
        $stage = ['viewing_request' => 'viewing', 'offer' => 'offer'][$intent] ?? null;
        if ($deal && $stage) {
            $deal->moveForwardTo($stage, 'The buyer\'s message reads as '.str_replace('_', ' ', $intent).'.');
        }
    }

    /** The spam and scam screen (Admin, AI agent settings, Helpers). */
    private function isSpam(string $text): bool
    {
        return (bool) config('agent.spam_filter', true) && app(EnquiryScreening::class)->flagged($text);
    }
}
