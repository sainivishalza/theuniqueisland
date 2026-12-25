<?php

namespace App\Support;

use App\Models\User;
use App\Settings\PanelSettings;
use Illuminate\Support\Facades\Http;

/** Health checks the owner can run in Admin, System, Site checks, and that run weekly by email: security settings and the mail domain's records. */
class SiteChecks
{
    /** @return array<int, array{check: string, ok: bool, note: string}> */
    public function security(): array
    {
        $rows = [
            ['check' => 'Debug mode is off', 'ok' => ! config('app.debug'), 'note' => config('app.debug') ? 'Set APP_DEBUG=false on the server: debug pages can show secrets.' : 'Off.'],
            ['check' => 'Running as production', 'ok' => app()->environment('production'), 'note' => 'APP_ENV is '.app()->environment().'.'],
            ['check' => 'Site address uses https', 'ok' => str_starts_with((string) config('app.url'), 'https://'), 'note' => (string) config('app.url')],
        ];
        $admins = User::role(['super_admin', 'admin'])->get();
        $without = $admins->filter(fn (User $u) => blank($u->getAppAuthenticationSecret()));
        $rows[] = ['check' => 'Every admin uses two-step sign-in', 'ok' => $without->isEmpty(), 'note' => $without->isEmpty() ? $admins->count().' admin(s), all with an authenticator app.' : 'Without it: '.$without->pluck('email')->implode(', ')];
        foreach (['/.env' => 'The .env file is not reachable from the web', '/storage/logs/laravel.log' => 'Error logs are not reachable from the web', '/.git/config' => 'The code history is not reachable from the web'] as $path => $label) {
            try {
                $status = Http::timeout(8)->withoutRedirecting()->get(rtrim((string) config('app.url'), '/').$path)->status();
                $rows[] = ['check' => $label, 'ok' => $status >= 400 || ($status >= 300 && $status < 400), 'note' => 'Answered '.$status.'.'];
            } catch (\Throwable) {
                $rows[] = ['check' => $label, 'ok' => true, 'note' => 'Could not be opened.'];
            }
        }

        return $rows;
    }

    /** @return array<int, array{check: string, ok: bool, note: string}> */
    public function mail(): array
    {
        $domain = $this->mailDomain();
        if (! $domain) {
            return [['check' => 'Mail domain', 'ok' => false, 'note' => 'No sending address is set (MAIL_FROM_ADDRESS).']];
        }
        $txt = fn (string $host) => collect(@dns_get_record($host, DNS_TXT) ?: [])->pluck('txt')->filter()->values();
        $spf = $txt($domain)->first(fn ($t) => str_starts_with(strtolower($t), 'v=spf1'));
        $dmarc = $txt('_dmarc.'.$domain)->first(fn ($t) => str_starts_with(strtolower($t), 'v=dmarc1'));
        $selector = app(PanelSettings::class)->dkim_selector ?: 'default';
        $dkim = $txt($selector.'._domainkey.'.$domain)->first(fn ($t) => str_contains(strtolower($t), 'v=dkim1') || str_contains($t, 'p='));

        return [
            ['check' => 'SPF record for '.$domain, 'ok' => (bool) $spf, 'note' => $spf ?: 'Missing: mail from the site may land in spam. Your mail provider gives the exact record.'],
            ['check' => 'DKIM record ('.$selector.')', 'ok' => (bool) $dkim, 'note' => $dkim ? 'Found.' : 'Not found for selector "'.$selector.'". Check the selector your mail provider uses (System, Panels) or add the record they give.'],
            ['check' => 'DMARC record', 'ok' => (bool) $dmarc, 'note' => $dmarc ?: 'Missing: add a TXT record at _dmarc.'.$domain.', for example v=DMARC1; p=none; rua=mailto:you@'.$domain],
        ];
    }

    public function mailDomain(): ?string
    {
        $from = (string) config('mail.from.address');

        return str_contains($from, '@') ? strtolower(substr($from, strpos($from, '@') + 1)) : null;
    }
}
