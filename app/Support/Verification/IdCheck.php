<?php

namespace App\Support\Verification;

use App\Models\Host;
use App\Models\OwnershipCheck;
use App\Settings\VerificationSettings;
use App\Support\Agent\AgentLog;
use App\Support\Channels\ChannelRefused;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Online ID checks of a seller through Sumsub or Onfido, set up in Admin, System, Ownership verification.
 *
 * The seller opens the provider's own page to show their ID: the site never sees or keeps the ID, its number or a face scan, only
 * the result (approved, declined or to review). Each check is paid to the provider, so the owner starts it.
 */
class IdCheck
{
    public function __construct(private VerificationSettings $settings) {}

    /** Starts a check for the seller and returns the provider's link to send them. */
    public function start(Host $host): OwnershipCheck
    {
        if (! $this->settings->idReady()) {
            throw new ChannelRefused('Online ID checks are not set up. Add a provider in System, Ownership verification.');
        }
        $external = 'host-'.$host->id.'-'.Str::lower(Str::random(8));
        [$reference, $link] = $this->settings->id_provider === 'onfido' ? $this->onfido($host, $external) : $this->sumsub($external);
        $check = OwnershipCheck::create(['host_id' => $host->id, 'kind' => 'id', 'status' => 'pending', 'provider' => $this->settings->id_provider,
            'reference' => $reference, 'details' => ['link' => $link, 'external_id' => $external]]);
        AgentLog::record('id_started', $check, ['provider' => $this->settings->id_provider]);

        return $check;
    }

    /** True when the provider's webhook call is signed with the secret saved in Admin. */
    public function signatureValid(string $provider, string $raw, array $headers): bool
    {
        $secret = (string) $this->settings->webhook_secret;
        if ($secret === '') {
            return false;
        }
        $given = (string) ($provider === 'onfido' ? ($headers['x-sha2-signature'] ?? '') : ($headers['x-payload-digest'] ?? ''));

        return $given !== '' && hash_equals(hash_hmac('sha256', $raw, $secret), strtolower($given));
    }

    /** Saves the result the provider sends back: approved, declined, or still waiting. Returns the check it updated. */
    public function receive(string $provider, array $payload): ?OwnershipCheck
    {
        if ($provider === 'onfido') {
            $object = (array) ($payload['payload']['object'] ?? []);
            $check = OwnershipCheck::where('kind', 'id')->where('provider', 'onfido')->where('reference', (string) ($object['id'] ?? ''))->first();
            $status = ['approved' => 'passed', 'declined' => 'failed', 'review' => 'needs_review', 'abandoned' => 'failed'][$object['status'] ?? ''] ?? null;
        } else {
            $check = OwnershipCheck::where('kind', 'id')->where('provider', 'sumsub')->where('reference', (string) ($payload['applicantId'] ?? ''))->first();
            $answer = $payload['reviewResult']['reviewAnswer'] ?? null;
            $status = ($payload['type'] ?? '') === 'applicantReviewed' ? ($answer === 'GREEN' ? 'passed' : ($answer === 'RED' ? 'failed' : 'needs_review')) : null;
        }
        if (! $check || ! $status) {
            return null;
        }
        $check->update(['status' => $status, 'checked_at' => now()]);
        AgentLog::record('id_result', $check, ['status' => $status]);

        return $check;
    }

    /** @return array{0: string, 1: string} applicant id and link */
    private function sumsub(string $external): array
    {
        $applicant = $this->sumsubCall('POST', '/resources/applicants?levelName='.rawurlencode($this->settings->sumsub_level), ['externalUserId' => $external]);
        $link = $this->sumsubCall('POST', '/resources/sdkIntegrations/levels/-/websdkLink', ['levelName' => $this->settings->sumsub_level, 'userId' => $external, 'ttlInSecs' => 7 * 86400]);

        return [(string) ($applicant['id'] ?? ''), (string) ($link['url'] ?? '')];
    }

    private function sumsubCall(string $method, string $path, array $body): array
    {
        $json = json_encode($body, JSON_UNESCAPED_SLASHES);
        $ts = (string) time();
        $response = Http::withHeaders([
            'X-App-Token' => (string) $this->settings->sumsub_app_token,
            'X-App-Access-Ts' => $ts,
            'X-App-Access-Sig' => hash_hmac('sha256', $ts.$method.$path.$json, (string) $this->settings->sumsub_secret),
        ])->withBody((string) $json, 'application/json')->timeout(20)->send($method, 'https://api.sumsub.com'.$path);
        if (! $response->successful()) {
            throw new ChannelRefused('Sumsub answered: '.Str::limit((string) ($response->json('description') ?? 'HTTP '.$response->status()), 200));
        }

        return (array) $response->json();
    }

    /** @return array{0: string, 1: string} workflow run id and link */
    private function onfido(Host $host, string $external): array
    {
        $base = 'https://api.'.($this->settings->onfido_region === 'us' ? 'us' : ($this->settings->onfido_region === 'ca' ? 'ca' : 'eu')).'.onfido.com/v3.6';
        $http = fn () => Http::withHeaders(['Authorization' => 'Token token='.$this->settings->onfido_api_token])->acceptJson()->timeout(20);
        $name = trim((string) ($host->user?->name ?? $host->display_name));
        $applicant = $http()->post($base.'/applicants', ['first_name' => Str::before($name, ' ') ?: 'Seller', 'last_name' => Str::after($name, ' ') ?: 'Seller']);
        $run = $applicant->successful() ? $http()->post($base.'/workflow_runs', ['workflow_id' => $this->settings->onfido_workflow_id, 'applicant_id' => $applicant->json('id'), 'tags' => [$external]]) : $applicant;
        if (! $run->successful()) {
            throw new ChannelRefused('Onfido answered: '.Str::limit((string) ($run->json('error.message') ?? 'HTTP '.$run->status()), 200));
        }

        return [(string) $run->json('id'), (string) $run->json('link.url')];
    }
}
