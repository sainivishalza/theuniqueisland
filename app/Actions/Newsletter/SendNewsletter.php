<?php

namespace App\Actions\Newsletter;

use App\Mail\NewsletterMessage;
use App\Models\Island;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

/**
 * Sends a newsletter to every CONFIRMED, not-unsubscribed subscriber, spread over time so shared hosting mail limits are respected.
 *
 * Interface: `__invoke(subject, markdownBody, ?sender) -> NewsletterCampaign` and `test(subject, markdownBody, email) -> void` (one mail, nothing recorded).
 * Every message carries that subscriber's own unsubscribe link. `newListings(days)` builds the "new this week" Markdown block from live listings.
 */
class SendNewsletter
{
    public function __invoke(string $subject, string $body, ?User $by = null): NewsletterCampaign
    {
        $campaign = NewsletterCampaign::create(['subject' => $subject, 'body' => $body, 'sent_by' => $by?->id]);
        $perMinute = max(1, (int) config('marketplace.newsletter_per_minute'));
        $count = 0;

        NewsletterSubscriber::whereNotNull('confirmed_at')->whereNull('unsubscribed_at')->orderBy('id')->each(function (NewsletterSubscriber $subscriber) use ($campaign, $perMinute, &$count) {
            Mail::to($subscriber->email)->later(now()->addMinutes(intdiv($count, $perMinute)), new NewsletterMessage($campaign->subject, $campaign->body, $subscriber->unsubscribeUrl()));
            $count++;
        });

        $campaign->update(['recipients_count' => $count, 'sent_at' => now()]);

        return $campaign;
    }

    public function test(string $subject, string $body, string $email): void
    {
        Mail::to($email)->queue(new NewsletterMessage('[Test] '.$subject, $body, url('/')));
    }

    /** Markdown list of the listings published in the last N days (empty string when there are none). */
    public function newListings(int $days = 7): string
    {
        $islands = Island::live()->where('published_at', '>=', now()->subDays($days))->with('country')->orderByDesc('published_at')->limit(10)->get();

        if ($islands->isEmpty()) {
            return '';
        }

        return "## New this week\n\n".$islands->map(fn (Island $i) => '- ['.$i->getTranslation('title', 'en').']('.route('islands.show', $i->slug).')'.($i->country ? ', '.$i->country->name : ''))->implode("\n")."\n";
    }
}
