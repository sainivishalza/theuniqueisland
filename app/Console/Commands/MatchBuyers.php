<?php

namespace App\Console\Commands;

use App\Models\AgentDraft;
use App\Models\Deal;
use App\Models\Island;
use App\Support\Agent\AgentLog;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * When a new island goes live, drafts a short note to buyers who asked about a similar island and agreed to follow-ups:
 * same country or the same kind of listing, and an asking price not far above the island they asked about.
 * Each note waits in Admin, AI agent for the owner to send; a buyer gets at most one such note a week.
 */
class MatchBuyers extends Command
{
    protected $signature = 'agent:match-buyers';

    protected $description = 'Draft notes to interested buyers about new islands that fit (a person sends each one)';

    public function handle(): int
    {
        if (! config('agent.enabled') || ! config('agent.match_buyers', true)) {
            return self::SUCCESS;
        }
        $made = 0;
        $new = Island::where('status', 'live')->where('is_private', false)->where('published_at', '>=', now()->subDays(2))->with('country')->limit(20)->get();
        foreach ($new as $island) {
            $deals = Deal::with(['island', 'enquiry'])->whereIn('stage', ['lead', 'viewing'])->whereNull('agent_paused_at')->whereNotNull('buyer_email')
                ->where(fn ($q) => $q->whereNull('island_id')->orWhere('island_id', '!=', $island->id))
                ->whereHas('enquiry', fn ($q) => $q->where('follow_up_consent', true))->limit(200)->get();
            foreach ($deals as $deal) {
                if ($made >= 20 || ! $this->fits($island, $deal) || $this->recentlyWritten($deal->buyer_email, $island->id)) {
                    continue;
                }
                $draft = AgentDraft::create(['source_type' => 'match', 'source_id' => $island->id, 'deal_id' => $deal->id, 'to_email' => Str::lower($deal->buyer_email),
                    'subject' => 'A new island that may suit you', 'body' => $this->body($island, $deal), 'intent' => 'general', 'status' => 'draft']);
                AgentLog::record('match_drafted', $draft, ['island' => $island->id]);
                $made++;
            }
        }
        $this->info("{$made} note(s) drafted.");

        return self::SUCCESS;
    }

    private function fits(Island $new, Deal $deal): bool
    {
        $asked = $deal->island;
        if (! $asked) {
            return false;
        }
        $sameKind = $asked->country_code === $new->country_code || ($asked->island_type && $asked->island_type === $new->island_type);
        $listing = array_intersect(['sale' => ['sale', 'both'], 'rent' => ['rent', 'both'], 'both' => ['sale', 'rent', 'both']][$asked->listing_type] ?? [], [$new->listing_type]) !== [];
        $price = ! $asked->sale_price || ! $new->sale_price || $asked->sale_currency !== $new->sale_currency || (float) $new->sale_price <= (float) $asked->sale_price * 1.5;

        return $sameKind && $listing && $price;
    }

    private function recentlyWritten(string $email, int $islandId): bool
    {
        return AgentDraft::where('source_type', 'match')->where('to_email', Str::lower($email))
            ->where(fn ($q) => $q->where('source_id', $islandId)->orWhere('created_at', '>=', now()->subDays(7)))->exists();
    }

    private function body(Island $island, Deal $deal): string
    {
        $first = Str::before(trim((string) $deal->buyer_name), ' ') ?: 'there';
        $facts = collect([
            $island->country?->name ?? $island->country_code,
            $island->area_ha ? rtrim(rtrim(number_format((float) $island->area_ha, 2, '.', ''), '0'), '.').' hectares' : null,
            $island->sale_price > 0 ? 'asking '.$island->sale_currency.' '.number_format((float) $island->sale_price) : null,
            $island->rent_price_night > 0 ? 'from '.$island->rent_currency.' '.number_format((float) $island->rent_price_night).' a night' : null,
        ])->filter()->implode(', ');

        return "Hi {$first},\n\nYou asked us about ".($deal->island?->getTranslation('title', 'en') ?: 'an island').', so I wanted to let you know about a new listing that may suit you: '
            .$island->getTranslation('title', 'en').($facts ? " ({$facts})" : '').".\n\n".route('islands.show', $island->slug)
            ."\n\nJust reply if you would like more details. If you would rather not hear about new islands, tell us and we will stop.\n\nThe Unique Island team";
    }
}
