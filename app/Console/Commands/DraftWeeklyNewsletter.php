<?php

namespace App\Console\Commands;

use App\Models\Island;
use App\Models\NewsletterCampaign;
use App\Settings\PanelSettings;
use Illuminate\Console\Command;

/** A draft of the week's new islands for the owner to check and send; it sends nothing itself. */
class DraftWeeklyNewsletter extends Command
{
    protected $signature = 'newsletter:draft-weekly';

    protected $description = 'Draft (never send) a newsletter of the new islands of the last seven days';

    public function handle(PanelSettings $panels): int
    {
        $subject = 'New islands this week, '.now()->format('j F Y');
        if (! $panels->weekly_newsletter_draft || NewsletterCampaign::where('subject', $subject)->exists()) {
            return self::SUCCESS;
        }
        $islands = Island::live()->where('is_private', false)->where('is_demo', false)->where('published_at', '>=', now()->subWeek())->with('country')->latest('published_at')->limit(12)->get();
        if ($islands->isEmpty()) {
            return self::SUCCESS;
        }
        $lines = $islands->map(fn (Island $i) => '- **['.$i->getTranslation('title', 'en').']('.route('islands.show', $i->slug).')**, '.($i->country?->name ?? $i->country_code)
            .($i->sale_price > 0 ? ', '.$i->sale_currency.' '.number_format((float) $i->sale_price) : ''));
        NewsletterCampaign::create(['subject' => $subject, 'body' => "New on The Unique Island this week:\n\n".$lines->implode("\n")
            ."\n\nAlways check the title with an independent local lawyer and never pay a deposit before it is verified."]);

        return self::SUCCESS;
    }
}
