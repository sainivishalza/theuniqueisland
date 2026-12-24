<?php

namespace App\Support\Verification;

use App\Models\CountryRegistry;
use App\Models\Island;
use App\Models\OwnershipCheck;
use App\Models\Provider;
use App\Models\User;
use App\Support\Agent\AgentLog;
use App\Support\Channels\ChannelRefused;
use App\Support\ListingRisk;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Checking that a seller owns an island, step by step: the agent's first checks, a registry look-up where a country allows one,
 * and a partner lawyer's confirmation, which alone can give the listing its Verified badge. Nothing here logs in to a government portal.
 */
class OwnershipChecks
{
    /** The agent's first pass: missing papers, names that do not match, an ID check not passed, and what the risk screen found. */
    public function firstPass(Island $island): OwnershipCheck
    {
        $island->loadMissing('host.user');
        $problems = [];
        if ($island->getMedia('documents')->isEmpty()) {
            $problems[] = 'No ownership documents are uploaded.';
        }
        if ($island->documents_expire_on && $island->documents_expire_on->isPast()) {
            $problems[] = 'The documents expired on '.$island->documents_expire_on->toFormattedDateString().'.';
        }
        if (blank($island->title_owner_name)) {
            $problems[] = 'The owner\'s name on the title is not filled in.';
        } elseif (($seller = $island->host?->user?->name) && ! self::namesMatch($island->title_owner_name, $seller) && ! self::namesMatch($island->title_owner_name, (string) $island->host?->company)) {
            $problems[] = 'The name on the title ("'.$island->title_owner_name.'") does not match the seller\'s account or company. A broker may be selling for the owner: ask for the owner\'s written permission.';
        }
        $id = OwnershipCheck::where('host_id', $island->host_id)->where('kind', 'id')->latest('id')->first();
        if (! $id) {
            $problems[] = 'The seller has not done an ID check.';
        } elseif ($id->status !== 'passed') {
            $problems[] = 'The seller\'s ID check is '.mb_strtolower(OwnershipCheck::STATUSES[$id->status] ?? $id->status).'.';
        }
        foreach (app(ListingRisk::class)->flags($island) as $flag) {
            $problems[] = $flag;
        }
        $check = OwnershipCheck::create(['island_id' => $island->id, 'host_id' => $island->host_id, 'kind' => 'first_pass', 'status' => $problems ? 'needs_review' : 'passed',
            'provider' => 'agent', 'details' => ['problems' => $problems], 'checked_at' => now()]);
        AgentLog::record('first_pass', $check, ['problems' => count($problems)]);

        return $check;
    }

    /** Looks the title number up on the country's official registry, only where the owner marked automated look-ups as allowed. */
    public function registry(Island $island, ?User $by = null): OwnershipCheck
    {
        $registry = CountryRegistry::where('country_code', $island->country_code)->first();
        if (! $registry) {
            throw new ChannelRefused('No registry is set up for this country yet (System, Land registries).');
        }
        if (! $registry->canLookUp()) {
            return OwnershipCheck::create(['island_id' => $island->id, 'kind' => 'registry', 'status' => 'pending', 'provider' => $registry->name,
                'details' => ['url' => $registry->url, 'checklist' => $registry->checklist, 'by_hand' => true], 'checked_by' => $by?->id,
                'notes' => 'Check it yourself on '.$registry->name.': this registry needs a sign-in or does not allow automated look-ups.']);
        }
        if (blank($island->title_number) || blank($island->title_owner_name)) {
            throw new ChannelRefused('Fill in the title number and the owner\'s name on the title first.');
        }
        $url = str_replace('{title}', rawurlencode((string) $island->title_number), (string) $registry->lookup_url);
        $response = Http::timeout(20)->withHeaders(['User-Agent' => 'TheUniqueIsland-OwnershipCheck/1.0'])->get($url);
        $found = $response->successful() && self::namesMatch((string) $island->title_owner_name, strip_tags((string) $response->body()), true);
        $check = OwnershipCheck::create(['island_id' => $island->id, 'kind' => 'registry', 'status' => $response->successful() ? ($found ? 'passed' : 'needs_review') : 'needs_review',
            'provider' => $registry->name, 'details' => ['url' => $url, 'http' => $response->status(), 'name_found' => $found], 'checked_by' => $by?->id, 'checked_at' => now(),
            'notes' => $found ? 'The owner\'s name on the title appears in the registry record.' : 'The name was not found automatically. Open the record and compare it yourself.']);
        AgentLog::record('registry_checked', $check, ['found' => $found]);

        return $check;
    }

    /** A partner lawyer confirmed in writing that the seller owns the island: only this gives the Verified badge. */
    public function lawyer(Island $island, Provider $firm, string $confirmedOn, User $by, ?string $note = null): OwnershipCheck
    {
        if (! $firm->is_published || $firm->kind !== 'lawyer') {
            throw new ChannelRefused('Choose one of your approved partner law firms.');
        }
        $check = OwnershipCheck::create(['island_id' => $island->id, 'host_id' => $island->host_id, 'kind' => 'lawyer', 'status' => 'passed', 'provider' => $firm->name,
            'provider_id' => $firm->id, 'checked_by' => $by->id, 'checked_at' => $confirmedOn, 'notes' => $note ? Str::limit($note, 1000, '') : null]);
        $island->save(); // the badge is worked out again
        AgentLog::record('lawyer_confirmed', $check, ['firm' => $firm->name]);

        return $check;
    }

    /** Whether two names are the same person or company, ignoring case, accents, titles and word order. */
    public static function namesMatch(string $a, string $b, bool $within = false): bool
    {
        $words = fn (string $s) => collect(preg_split('/[^\p{L}\p{N}]+/u', Str::lower(Str::ascii($s))) ?: [])
            ->reject(fn ($w) => $w === '' || in_array($w, ['mr', 'mrs', 'ms', 'dr', 'atty', 'inc', 'ltd', 'llc', 'corp', 'corporation', 'the'], true))->values();
        $need = $words($a);
        $have = $words($b);
        if ($need->isEmpty() || $have->isEmpty()) {
            return false;
        }

        return $within ? $need->diff($have)->isEmpty() : $need->diff($have)->isEmpty() && $have->diff($need)->isEmpty();
    }
}
