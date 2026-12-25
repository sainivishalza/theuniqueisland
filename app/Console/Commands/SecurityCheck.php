<?php

namespace App\Console\Commands;

use App\Settings\PanelSettings;
use App\Settings\SiteSettings;
use App\Support\SiteChecks;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/** Every Monday, emails the owner the security and mail checks that need fixing. Changes nothing. */
class SecurityCheck extends Command
{
    protected $signature = 'security:check';

    protected $description = 'Email the security and mail-record checks that need fixing';

    public function handle(SiteChecks $checks, PanelSettings $panels, SiteSettings $site): int
    {
        if (! $panels->security_check) {
            return self::SUCCESS;
        }
        $failing = collect([...$checks->security(), ...$checks->mail()])->reject(fn ($row) => $row['ok']);
        $this->info($failing->count().' check(s) to fix.');
        $to = config('agent.alert_email') ?: $site->contact_email;
        if ($failing->isNotEmpty() && $to) {
            Mail::raw("These site checks need fixing:\n\n".$failing->map(fn ($r) => '- '.$r['check'].': '.$r['note'])->implode("\n")."\n\nSee Admin, System, Site checks.",
                fn ($m) => $m->to($to)->subject('Weekly site check: '.$failing->count().' thing(s) to fix'));
        }

        return self::SUCCESS;
    }
}
