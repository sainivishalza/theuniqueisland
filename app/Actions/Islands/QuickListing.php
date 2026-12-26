<?php

namespace App\Actions\Islands;

use App\Models\Conversation;
use App\Models\Host;
use App\Models\Island;
use App\Models\MailMessage;
use App\Models\OutreachLead;
use App\Models\User;
use App\Notifications\ListingSubmitted;
use App\Settings\OutreachSettings;
use App\Support\Agent\AgentLog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * A broker the finder invited lists an island in a couple of minutes, from the link in our email, with no account to make first.
 * The island waits as "pending" until staff check it; nothing shows on the site before that.
 * The broker profile is tied to the address we wrote to, which the link proves they read.
 */
class QuickListing
{
    public const MAX_ISLANDS_PER_LEAD = 10;

    public function __construct(private AttachIslandMedia $media) {}

    /**
     * @param  array{island_name: string, listing_type: string, country_code: string, region?: ?string, area_ha?: ?float, price: float, currency: string, description: string, contact_name: string, contact_email: string, phone?: ?string}  $data
     * @param  array<int, UploadedFile>  $photos
     */
    public function __invoke(OutreachLead $lead, array $data, array $photos, bool $signInLink = true): Island
    {
        if ($lead->kind !== 'broker' || ! $lead->email) {
            throw new RuntimeException('This link is not for listing islands.');
        }
        if ($lead->host && $lead->host->islands()->count() >= self::MAX_ISLANDS_PER_LEAD) {
            throw new RuntimeException('You have listed the most islands this link allows. Please reply to our email to add more.');
        }

        $isNew = ! $lead->host;
        $island = DB::transaction(function () use ($lead, $data) {
            $host = $lead->host ?? $this->host($lead, $data['contact_name']);
            $sale = $data['listing_type'] === 'sale';

            $island = Island::create([
                'host_id' => $host->id, 'title' => ['en' => trim($data['island_name'])], 'description' => ['en' => trim($data['description'])],
                'listing_type' => $data['listing_type'], 'status' => 'pending', 'country_code' => $data['country_code'], 'region' => $data['region'] ?? null,
                'area_ha' => $data['area_ha'] ?? null,
                'sale_price' => $sale ? $data['price'] : null, 'sale_currency' => $sale ? $data['currency'] : 'USD',
                'rent_price_night' => $sale ? null : $data['price'], 'rent_currency' => $sale ? 'USD' : $data['currency'],
                'source_url' => $lead->website, 'asset_source' => 'broker_feed', 'permission_date' => today(),
            ]);
            $contact = 'Listed through the invitation link on '.now()->format('j M Y').'. Contact: '.Str::limit($data['contact_name'], 120, '').', '.Str::lower($data['contact_email'])
                .(filled($data['phone'] ?? null) ? ', '.Str::limit((string) $data['phone'], 40, '') : '');
            $lead->update(['status' => 'joined', 'host_id' => $host->id, 'notes' => trim(($lead->notes ? $lead->notes."\n" : '').$contact)]);

            return $island;
        });

        if ($photos !== []) {
            ($this->media)($island, $photos, Str::limit($island->getTranslation('title', 'en'), 150, ''));
        }
        AgentLog::record('quick_listing', $island, ['lead' => $lead->id]);
        // The first island opens their broker dashboard: a link to set a password, sent to the address we invited.
        if ($isNew && $signInLink && app(OutreachSettings::class)->quick_listing_signin) {
            Password::sendResetLink(['email' => Str::lower((string) $lead->email)]);
        }
        $admins = User::role(['super_admin', 'admin', 'moderator'])->get();
        if ($admins->isNotEmpty()) {
            Notification::send($admins, new ListingSubmitted($island));
        }

        return $island;
    }

    private function host(OutreachLead $lead, string $contactName): Host
    {
        $email = Str::lower($lead->email);
        $user = User::where('email', $email)->first();
        // An existing staff account is never turned into a broker by a link.
        if ($user && $user->hasAnyRole(['super_admin', 'admin', 'moderator', 'partner'])) {
            throw new RuntimeException('This link cannot be used. Please reply to our email instead.');
        }
        $user ??= User::create(['name' => Str::limit(trim($contactName) ?: $lead->name, 120, ''), 'email' => $email, 'password' => Str::password(32)]);
        $host = $user->host ?? Host::create([
            'user_id' => $user->id, 'display_name' => $lead->name, 'company' => $lead->name, 'website' => $lead->website,
            'status' => 'approved', 'is_broker' => true, 'permission_status' => 'agreed', 'permission_at' => now(), 'contacted_at' => $lead->contacted_at,
        ]);
        // The link reached this address, so it is theirs; the host role opens the broker dashboard once they set a password.
        $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now()])->save();
        $user->assignRole('host');
        MailMessage::whereNull('host_id')->where('email', $email)->update(['host_id' => $host->id]);
        Conversation::syncEmail($email);

        return $host;
    }
}
