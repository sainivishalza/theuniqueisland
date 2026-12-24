<?php

namespace App\Console\Commands;

use App\Models\Island;
use App\Models\NewsletterCampaign;
use App\Support\Agent\AgentLog;
use Illuminate\Console\Command;

/**
 * On the first of each month, drafts a newsletter of the islands listed in the last month. It waits, unsent, in Admin,
 * Newsletter campaigns: the owner reads it, edits it and sends it there.
 */
class DraftMonthlyNewsletter extends Command
{
    protected $signature = 'newsletter:draft-monthly';

    protected $description = 'Draft (never send) a newsletter of last month\'s new islands';

    public function handle(): int
    {
        if (! config('agent.monthly_newsletter', true)) {
            return self::SUCCESS;
        }
        $month = now()->subMonthNoOverflow();
        $subject = 'New islands in '.$month->format('F Y');
        if (NewsletterCampaign::where('subject', $subject)->exists()) {
            return self::SUCCESS;
        }
        $islands = Island::where('status', 'live')->where('is_private', false)->whereBetween('published_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
            ->with('country')->latest('published_at')->limit(12)->get();
        if ($islands->isEmpty()) {
            $this->info('No new islands last month.');

            return self::SUCCESS;
        }
        $lines = $islands->map(fn (Island $i) => '- **['.$i->getTranslation('title', 'en').']('.route('islands.show', $i->slug).')**, '.($i->country?->name ?? $i->country_code)
            .($i->area_ha ? ', '.rtrim(rtrim(number_format((float) $i->area_ha, 2, '.', ''), '0'), '.').' ha' : '')
            .($i->sale_price > 0 ? ', '.$i->sale_currency.' '.number_format((float) $i->sale_price) : ''));
        $campaign = NewsletterCampaign::create(['subject' => $subject, 'body' => "Here are the islands listed on The Unique Island in ".$month->format('F').":\n\n".$lines->implode("\n")
            ."\n\nAs always, check the title with an independent local lawyer and never pay a deposit before it is verified."]);
        AgentLog::record('newsletter_drafted', $campaign, ['islands' => $islands->count()]);
        $this->info('Draft saved in Newsletter campaigns.');

        return self::SUCCESS;
    }
}
