<?php

namespace App\Console\Commands;

use App\Actions\Outreach\FindLeads;
use App\Settings\OutreachSettings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/** Finds new island brokers and law firms on the web. Nothing is sent here; outreach:send writes to them. */
class FindOutreachLeads extends Command
{
    protected $signature = 'outreach:find {kind=both : broker, lawyer or both} {--requested : run only when someone pressed Find now in Admin}';

    public const REQUEST_KEY = 'outreach:find:requested';

    /** Asks the scheduler to run a search within five minutes, so a web request never waits for it. */
    public static function request(): void
    {
        Cache::put(self::REQUEST_KEY, true, now()->addHours(2));
    }

    protected $description = 'Find new island brokers and law firms on the web';

    public function handle(FindLeads $find): int
    {
        if ($this->option('requested') && ! Cache::pull(self::REQUEST_KEY)) {
            return self::SUCCESS;
        }
        if (! config('agent.enabled') || ! config('agent.outreach_enabled', true)) {
            $this->info('The agent or its outreach is off.');

            return self::SUCCESS;
        }
        $both = app(OutreachSettings::class)->find_lawyers ? ['broker', 'lawyer'] : ['broker'];
        foreach ($this->argument('kind') === 'both' ? $both : [(string) $this->argument('kind')] as $kind) {
            $r = $find($kind);
            $this->info("{$kind}: {$r['searched']} search(es), {$r['found']} new firm(s), {$r['with_email']} with a business address.".($r['errors'] ? ' '.implode(' ', $r['errors']) : ''));
        }

        return self::SUCCESS;
    }
}
