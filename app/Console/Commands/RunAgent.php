<?php

namespace App\Console\Commands;

use App\Actions\Agent\DraftPublicAnswer;
use App\Actions\Agent\DraftReply;
use App\Actions\Agent\DropStaleDrafts;
use App\Models\AgentDraft;
use App\Models\ChannelMessage;
use App\Models\Enquiry;
use App\Models\IslandQuestion;
use App\Models\MailMessage;
use App\Support\Agent\AgentBrain;
use App\Support\Channels\Meta;
use App\Support\Channels\WhatsApp;
use Illuminate\Console\Command;

/** Writes the agent's replies to new mail and enquiries from the last three days. Nothing is sent: replies wait in Admin, Agent. */
class RunAgent extends Command
{
    protected $signature = 'agent:run';

    protected $description = 'Draft AI replies to new mail and enquiries (a person approves each one)';

    public function handle(DraftReply $draft, AgentBrain $brain, DraftPublicAnswer $publicAnswer, WhatsApp $whatsapp, Meta $meta, DropStaleDrafts $dropStale): int
    {
        $dropStale();

        if (! config('agent.enabled') || ! $brain->configured()) {
            $this->info('The agent is off or has no AI provider.');

            return self::SUCCESS;
        }
        $left = max(1, (int) config('agent.batch', 5));
        $done = 0;

        $mail = MailMessage::notFromSite()->where('direction', 'in')->where('is_spam', false)->where('created_at', '>=', now()->subDays(3))
            ->where(fn ($q) => $q->where('email', 'not like', 'mailer-daemon@%')->where('email', 'not like', 'postmaster@%')->where('email', 'not like', 'no%reply@%'))
            ->whereNotIn('id', AgentDraft::where('source_type', 'mail')->select('source_id'))->oldest('id')->limit($left)->get();
        foreach ($mail as $message) {
            $done += $draft->forMail($message) ? 1 : 0;
        }

        $enquiries = Enquiry::with('island.host', 'deal')->where('status', 'new')->where('type', '!=', 'report')->where('created_at', '>=', now()->subDays(3))
            ->whereNotIn('id', AgentDraft::where('source_type', 'enquiry')->select('source_id'))->oldest('id')->limit($left)->get();
        foreach ($enquiries as $enquiry) {
            $done += $draft->forEnquiry($enquiry) ? 1 : 0;
        }
        // WhatsApp, Facebook and Instagram messages, once connected: drafts wait in Admin, Inbox, on the same channel.
        $channels = array_keys(array_filter(['whatsapp' => $whatsapp->connected(), 'facebook' => $meta->connectedFor('facebook'), 'instagram' => $meta->connectedFor('instagram')]));
        foreach ($channels as $channel) {
            $messages = ChannelMessage::with('conversation')->where('direction', 'in')->where('created_at', '>=', now()->subDays(1))
                ->whereHas('conversation', fn ($q) => $q->where('channel', $channel))
                ->whereNotIn('id', AgentDraft::where('source_type', $channel)->select('source_id'))->oldest('id')->limit($left)->get();
            foreach ($messages as $message) {
                $done += $draft->forChannelMessage($message) ? 1 : 0;
            }
        }

        // General public questions get a draft answer that waits for the owner's approval.
        foreach (IslandQuestion::where('status', 'pending')->whereNull('island_id')->whereNull('answer')->oldest('id')->limit($left)->get() as $question) {
            $done += $publicAnswer($question) ? 1 : 0;
        }
        $this->info("{$done} message(s) handled.");

        return self::SUCCESS;
    }
}
