<?php

namespace App\Models;

use App\Settings\PanelSettings;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** @property Carbon|null $availability_confirmed_at */
class Host extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, LogsActivity;

    protected $fillable = [
        'user_id', 'display_name', 'company', 'licence_no', 'bio', 'verified_at',
        'status', 'plan', 'referred_by', 'plan_id', 'plan_ends_at', 'plan_warned_at',
        'is_broker', 'commission_percent', 'agreement_signed_on', 'agreement_ref',
        'permission_status', 'contacted_at', 'followed_up_at', 'permission_at', 'availability_asked_at', 'availability_confirmed_at',
        'agreement_accepted_at', 'agreement_accepted_name', 'rent_commission_percent',
        'language', 'email_bounced_at', 'reported_at', 'agreement_signature', 'website',
    ];

    public const PERMISSION = ['not_contacted' => 'Not contacted', 'sent' => 'Sent', 'replied' => 'Replied', 'agreed' => 'Agreed', 'refused' => 'Refused'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['permission_status', 'agreement_accepted_at', 'status', 'plan', 'verified_at', 'is_broker', 'commission_percent', 'agreement_signed_on'])->logOnlyDirty();
    }

    protected function casts(): array
    {
        return ['opened_at' => 'datetime', 'verified_at' => 'datetime', 'plan_ends_at' => 'datetime', 'plan_warned_at' => 'datetime', 'is_broker' => 'boolean', 'commission_percent' => 'decimal:2', 'agreement_signed_on' => 'date', 'rent_commission_percent' => 'decimal:2',
            'contacted_at' => 'datetime', 'followed_up_at' => 'datetime', 'permission_at' => 'datetime', 'availability_asked_at' => 'datetime', 'availability_confirmed_at' => 'datetime', 'agreement_accepted_at' => 'datetime', 'email_bounced_at' => 'datetime', 'reported_at' => 'datetime'];
    }

    public function registerMediaCollections(): void
    {
        // Private ID/licence documents: stored on the local (non-public) disk.
        $this->addMediaCollection('id_document')->useDisk('local');
        // The picture visitors see on the host's profile and listings.
        $this->addMediaCollection('photo')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('avatar')->fit(Fit::Crop, 400, 400)->format('webp')->performOnCollections('photo')->nonQueued();
    }

    public function photoUrl(): ?string
    {
        return $this->getFirstMediaUrl('photo', 'avatar') ?: null;
    }

    /** Host applications that came through this host's referral link. */
    public function referrals(): HasMany
    {
        return $this->hasMany(self::class, 'referred_by', 'user_id');
    }

    public function currentPlan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    public function planRequests(): HasMany
    {
        return $this->hasMany(PlanRequest::class);
    }

    public function replyTemplates(): HasMany
    {
        return $this->hasMany(ReplyTemplate::class)->orderBy('title');
    }

    /** Needs at least this many answered enquiries (last 90 days) before a response time is claimed. */
    public const RESPONSE_MIN_SAMPLE = 3;

    /** Median minutes from an enquiry arriving to the host's first reply, or null when there is not enough history to say. */
    public function medianReplyMinutes(): ?int
    {
        $minutes = Enquiry::query()->whereIn('enquiries.island_id', $this->islands()->select('id'))
            ->where('enquiries.created_at', '>=', now()->subDays(90))
            ->join('enquiry_replies', 'enquiry_replies.enquiry_id', '=', 'enquiries.id')
            ->groupBy('enquiries.id', 'enquiries.created_at')->limit(200)
            ->get(['enquiries.id', 'enquiries.created_at', \DB::raw('min(enquiry_replies.created_at) as first_reply')])
            ->map(fn ($e) => max(0, Carbon::parse($e->created_at)->diffInMinutes(Carbon::parse($e->first_reply), true)))
            ->sort()->values();

        return $minutes->count() >= self::RESPONSE_MIN_SAMPLE ? (int) $minutes[intdiv($minutes->count(), 2)] : null;
    }

    /** "Usually replies within a day", or null (no claim) when slow or unknown. */
    public function responseTimeLabel(): ?string
    {
        $m = $this->medianReplyMinutes();

        return match (true) {
            $m === null => null,
            $m <= 60 => 'Usually replies within an hour',
            $m <= 1440 => 'Usually replies within a day',
            $m <= 4320 => 'Usually replies within 3 days',
            default => null,
        };
    }

    /** True while the broker has confirmed their listings within the last 45 days. */
    public function confirmsListings(): bool
    {
        return (bool) $this->availability_confirmed_at?->gt(now()->subDays(45));
    }

    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class)->latest();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function islands(): HasMany
    {
        return $this->hasMany(Island::class);
    }

    /** Brought other brokers or owners who were approved: shown as a "Brings partners" badge while broker invites are on. */
    public function bringsPartners(): bool
    {
        if (! $this->user_id || ! rescue(fn () => app(\App\Settings\PanelSettings::class)->broker_invites, false, false)) {
            return false;
        }

        return ($this->approved_referrals_count ?? $this->referrals()->where('status', 'approved')->count()) >= 1;
    }

    public function brokerReviews(): HasMany
    {
        return $this->hasMany(BrokerReview::class);
    }

    /**
     * Top partner: an approved host with at least 5 live islands, or at least 3 approved buyer reviews averaging 4.5 or more.
     * Pass the live island count when it is already loaded, to save a query.
     */
    public function isTopPartner(?int $liveIslands = null): bool
    {
        if (! app(PanelSettings::class)->top_partner_badge || $this->status !== 'approved') {
            return false;
        }
        if (($liveIslands ?? $this->islands()->live()->count()) >= 5) {
            return true;
        }
        // The hosts list loads these two numbers with the hosts, so no query runs per host there.
        $count = $this->approved_reviews_count ?? $this->brokerReviews()->where('status', 'approved')->count();
        $average = $this->approved_reviews_avg ?? ($count ? $this->brokerReviews()->where('status', 'approved')->avg('rating') : 0);

        return $count >= 3 && (float) $average >= 4.5;
    }
}
