<?php

namespace App\Console\Commands;

use App\Actions\Outreach\FindLeads;
use Illuminate\Console\Command;

/** Finds new island brokers and law firms on the web. Nothing is sent here; outreach:send writes to them. */
class FindOutreachLeads extends Command
{
    protected $signature = 'outreach:find {kind=both : broker, lawyer or both}';

    protected $description = 'Find new island brokers and law firms on the web';

    public function handle(FindLeads $find): int
    {
        if (! config('agent.enabled') || ! config('agent.outreach_enabled', true)) {
            $this->info('The agent or its outreach is off.');

            return self::SUCCESS;
        }
        foreach ($this->argument('kind') === 'both' ? ['broker', 'lawyer'] : [(string) $this->argument('kind')] as $kind) {
            $r = $find($kind);
            $this->info("{$kind}: {$r['searched']} search(es), {$r['found']} new firm(s), {$r['with_email']} with a business address.".($r['errors'] ? ' '.implode(' ', $r['errors']) : ''));
        }

        return self::SUCCESS;
    }
}
