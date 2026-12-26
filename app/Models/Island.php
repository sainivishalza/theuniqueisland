<?php

namespace App\Models;

use App\Actions\Deals\FlagOurBuyers;
use App\Jobs\AnnounceNewIsland;
use App\Jobs\NotifyInstantSearchMatches;
use App\Jobs\NotifyPriceDrop;
use App\Jobs\NotifySoldIslandAlternatives;
use App\Jobs\PingIndexNow;
use App\Jobs\PushNewIsland;
use App\Notifications\IslandStatusChanged;
use App\Settings\IntegrationSettings;
use App\Settings\PanelSettings;
use App\Settings\SiteSettings;
use App\Settings\VerificationSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

class Island extends Model implements HasMedia
{
    use HasFactory, HasTranslations, InteractsWithMedia, LogsActivity;

    public array $translatable = ['title', 'tagline', 'description'];

    /** New listings offer the story view beside the photos; a host can switch it off. */
    protected $attributes = ['story_enabled' => true];

    protected $fillable = [
        'slug', 'host_id', 'title', 'tagline', 'description', 'listing_type',
        'status', 'country_code', 'region', 'lat', 'lng', 'pin_approximate', 'proposed_lat', 'proposed_lng', 'nearest_city',
        'distance_to_city_km', 'area_ha', 'island_type', 'ownership_type', 'lease_years', 'sale_price',
        'sale_currency', 'rent_price_night', 'rent_price_week', 'rent_currency', 'min_nights', 'max_guests',
        'bedrooms', 'bathrooms', 'amenities', 'rules', 'cancellation_policy', 'video_url', 'offers_by', 'building_rules', 'nearest_hospital', 'hospital_km', 'supply_port', 'supply_port_km',
        'source_url', 'is_featured', 'is_verified', 'is_demo', 'views', 'published_at',
        'expires_at', 'meta_title', 'meta_description', 'expiry_warned_at', 'rejection_reason', 'verification', 'title_owner_name', 'title_number',
        'verified_at', 'nearest_airport', 'airport_distance_km', 'airport_minutes', 'model_labels', 'boat_access', 'climate', 'documents_expire_on',
        'documents_reminder_sent_at', 'site_visited_on', 'guest_info', 'rent_price_month', 'tour_mode', 'story_enabled',
        'story_scenes', 'asset_source', 'permission_date', 'rent_to_buy', 'is_private', 'external_ref',
    ];

    protected function casts(): array
    {
        return [
            'amenities' => 'array',
            'is_featured' => 'boolean',
            'is_verified' => 'boolean',
            'verification' => 'array',
            'verified_at' => 'datetime',
            'story_enabled' => 'boolean',
            'story_scenes' => 'array',
            'model_labels' => 'array',
            'is_demo' => 'boolean',
            'published_at' => 'datetime',
            'expiry_warned_at' => 'datetime',
            'documents_expire_on' => 'date',
            'rent_to_buy' => 'boolean',
            'is_private' => 'boolean',
            'offers_by' => 'date',
            'pin_approximate' => 'boolean',
            'site_visited_on' => 'date',
            'rent_price_month' => 'decimal:2',
            'documents_reminder_sent_at' => 'datetime',
            'expires_at' => 'datetime',
            'sale_price' => 'decimal:2',
            'rent_price_night' => 'decimal:2',
            'rent_price_week' => 'decimal:2',
            'area_ha' => 'decimal:2',
        ];
    }

    /** The "Verified" badge is earned, never set by hand: the admin must have seen the documents AND spoken to the host. */
    public const VERIFICATION_CHECKS = ['documents_seen' => 'Ownership documents seen and look genuine', 'host_called' => 'Spoke to the host (call or video)', 'lawyer_confirmed' => 'An independent partner lawyer confirmed the seller owns it', 'site_visit' => 'Site visited or independently confirmed (optional extra)'];

    protected static function booted(): void
    {
        static::saving(function (Island $island) {
            // Someone who moves a pin knows better than the area lookup: it stops being approximate.
            if ($island->exists && $island->isDirty(['lat', 'lng']) && ! $island->isDirty('pin_approximate')) {
                $island->pin_approximate = false;
            }

            $checks = (array) $island->verification;
            // "Lawyer confirmed" is never ticked by hand: it comes only from a partner lawyer's confirmation recorded in Ownership checks.
            $lawyer = $island->exists && OwnershipCheck::where('island_id', $island->id)->where('kind', 'lawyer')->where('status', 'passed')->exists();
            $checks = array_values(array_unique(array_merge(array_diff($checks, ['lawyer_confirmed']), $lawyer ? ['lawyer_confirmed'] : [])));
            $island->verification = $checks ?: $island->verification;
            $needsLawyer = (bool) rescue(fn () => app(VerificationSettings::class)->needs_lawyer, true, false);
            $verified = in_array('documents_seen', $checks, true) && in_array('host_called', $checks, true) && (! $needsLawyer || $lawyer); // a list of ticked check keys
            $island->is_verified = $verified;
            $island->verified_at = $verified ? ($island->verified_at ?? now()) : null;
        });

        static::updated(function (Island $island) {
            // Search engines hear about a live listing whose words or price changed. Going live is handled below.
            if ($island->status === 'live' && ! $island->is_private && ! $island->wasChanged('status')
                && $island->wasChanged(['title', 'description', 'sale_price', 'rent_price_night', 'rent_price_week', 'slug'])
                && rescue(fn () => app(IntegrationSettings::class)->indexnow, false, false)) {
                dispatch(new PingIndexNow($island->id))->afterCommit();
            }

            // Remember every change of the asking price, so visitors can see "price reduced" and history.
            if ($island->wasChanged('sale_price') && (float) $island->getOriginal('sale_price') > 0 && (float) $island->sale_price > 0) {
                $island->priceChanges()->create(['old_price' => $island->getOriginal('sale_price'), 'new_price' => $island->sale_price, 'currency' => $island->sale_currency ?? 'USD']);

                if ((float) $island->sale_price < (float) $island->getOriginal('sale_price')) {
                    dispatch(new NotifyPriceDrop($island->id, (float) $island->getOriginal('sale_price'), (float) $island->sale_price))->afterCommit();
                }
            }

            // A listing that just went live is matched against saved searches that want an instant email.
            if ($island->wasChanged('status') && $island->status === 'live') {
                dispatch(new NotifyInstantSearchMatches($island->id))->afterCommit();
                if (rescue(fn () => app(IntegrationSettings::class)->telegram_alerts, false, false)) {
                    dispatch(new AnnounceNewIsland($island->id))->afterCommit();
                }
                if (rescue(fn () => app(IntegrationSettings::class)->indexnow, false, false)) {
                    dispatch(new PingIndexNow($island->id))->afterCommit();
                }
                if (rescue(fn () => app(IntegrationSettings::class)->push_alerts, false, false)) {
                    dispatch(new PushNewIsland($island->id))->afterCommit();
                }
            }

            // Sold or taken down while our buyer was on it: the owner is told, so the commission is not lost.
            if ($island->wasChanged('status') && $island->getOriginal('status') === 'live' && $island->status !== 'live') {
                rescue(fn () => app(FlagOurBuyers::class)($island));
            }

            // A sold island: people still waiting on it hear about similar islands, once.
            if ($island->wasChanged('status') && $island->status === 'sold') {
                dispatch(new NotifySoldIslandAlternatives($island->id))->afterCommit();
            }

            if ($island->wasChanged('status') && in_array($island->status, ['live', 'rejected'], true) && $island->getOriginal('status') === 'pending') {
                $island->host?->user?->notify(new IslandStatusChanged($island));
            }
        });

        static::creating(function (Island $island) {
            $island->slug ??= Str::slug($island->getTranslation('title', 'en')).'-'.Str::lower(Str::random(5));
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['status', 'is_featured', 'is_verified'])->logOnlyDirty();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photos');
        // Photo updates from the host: each with a short note, shown with the day it was added.
        $this->addMediaCollection('journal');
        // A real 3D scan (.glb, at most 25 MB). One per island.
        $this->addMediaCollection('model')->singleFile();
        // Captions (.vtt) for an .mp4 video, so it can be followed without sound.
        $this->addMediaCollection('captions')->singleFile();
        // Ownership documents are private: stored off the public disk and served only to the owner and admins.
        $this->addMediaCollection('documents')->useDisk('local');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $photos = app(SiteSettings::class);
        $this->addMediaConversion('thumb')->width(400)->format('webp')->quality($photos->photo_quality)->performOnCollections('photos')->nonQueued();
        $this->addMediaConversion('tiny')->width(24)->format('webp')->quality(40)->performOnCollections('photos')->nonQueued();
        $this->addMediaConversion('card')->width(800)->format('webp')->quality($photos->photo_quality)->performOnCollections('photos', 'journal')->nonQueued();
        $this->addMediaConversion('hero')->fit(Fit::Max, $photos->photo_max_width, $photos->photo_max_width)->format('webp')->quality($photos->photo_quality)->performOnCollections('photos')->nonQueued();
    }

    /** Adds `rating_avg` and `rating_count` (approved reviews only) as columns, so listing pages need no extra queries per island. */
    /** The points of a small line chart of the asking price over time, in a 200 by 50 box. */
    public function priceSparkline(): string
    {
        $changes = $this->priceChanges->sortBy([['created_at', 'asc'], ['id', 'asc']])->values();
        if ($changes->isEmpty()) {
            return '';
        }
        $series = collect([(float) $changes->first()->old_price])->concat($changes->map(fn ($c) => (float) $c->new_price))->values();
        $low = $series->min();
        $span = max(1.0, $series->max() - $low);

        return $series->map(fn (float $v, int $i) => round($i * 200 / max(1, $series->count() - 1), 1).','.round(45 - ($v - $low) / $span * 40, 1))->implode(' ');
    }

    public function scopeWithRating(Builder $query): Builder
    {
        $approved = fn ($q) => $q->where('status', 'approved');

        return $query->withAvg(['reviews as rating_avg' => $approved], 'rating')->withCount(['reviews as rating_count' => $approved]);
    }

    public function panoramas(): HasMany
    {
        return $this->hasMany(IslandPanorama::class)->orderBy('sort')->orderBy('id');
    }

    public function seasonalPrices(): HasMany
    {
        return $this->hasMany(IslandSeasonalPrice::class)->orderBy('date_from');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(IslandQuestion::class);
    }

    public function priceChanges(): HasMany
    {
        return $this->hasMany(IslandPriceChange::class)->latest('created_at')->latest('id');
    }

    /** Days a price cut stays advertised as "Price reduced". */
    public const PRICE_DROP_DAYS = 60;

    /** Adds `dropped_from` (the price before the latest cut in the last 60 days, or null) so cards need no extra query per island. */
    public function scopeWithPriceDrop(Builder $query): Builder
    {
        $since = now()->subDays(self::PRICE_DROP_DAYS)->toDateTimeString();

        if (empty($query->getQuery()->columns)) {
            $query->select('islands.*');
        }

        return $query->addSelect(['dropped_from' => IslandPriceChange::select('old_price')->whereColumn('island_id', 'islands.id')
            ->whereColumn('new_price', '<', 'old_price')->where('created_at', '>=', $since)->orderByDesc('created_at')->orderByDesc('id')->limit(1)]);
    }

    /** The hosts whose plan features their islands right now (a subquery returning 1). */
    private static function planFeaturedQuery(): Builder
    {
        return Host::query()->selectRaw('1')->join('plans', 'plans.id', '=', 'hosts.plan_id')->whereColumn('hosts.id', 'islands.host_id')
            ->where('plans.featured', true)->where(fn ($q) => $q->whereNull('hosts.plan_ends_at')->orWhere('hosts.plan_ends_at', '>', now()))->limit(1);
    }

    /** Adds `plan_featured` (1 or null): the host's plan puts this island first. */
    public function scopeWithPlanFeatured(Builder $query): Builder
    {
        if (empty($query->getQuery()->columns)) {
            $query->select('islands.*');
        }

        return $query->addSelect(['plan_featured' => self::planFeaturedQuery()]);
    }

    /** Islands an admin featured by hand, or whose host's plan features them. */
    public function scopeFeaturedAnyWay(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->where('is_featured', true)->orWhereExists(self::planFeaturedQuery()));
    }

    /** Everything a listing card shows beyond the island's own columns, in the fewest queries: rating and price cut. */
    public function scopeForCards(Builder $query): Builder
    {
        return $query->withRating()->withPriceDrop()->withPlanFeatured()->withTourFlags();
    }

    /** Adds `has_panoramas` and `has_model` as columns so cards can show tour badges without extra queries. */
    public function scopeWithTourFlags(Builder $query): Builder
    {
        return $query->withExists(['panoramas as has_panoramas', 'media as has_model' => fn ($q) => $q->where('collection_name', 'model')]);
    }

    /** Islands with at least one real view: 360 photos, a video link or a 3D model. */
    public function scopeHasTour(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q->whereHas('panoramas')->orWhereNotNull('video_url')->orWhereHas('media', fn ($m) => $m->where('collection_name', 'model')));
    }

    /** Sale price per hectare, or null when either number is missing. */
    public function pricePerHectare(): ?float
    {
        return $this->sale_price && (float) $this->area_ha > 0 ? (float) $this->sale_price / (float) $this->area_ha : null;
    }

    public function scopeLive(Builder $query): Builder
    {
        // A private listing is only "live" for a visitor who opened its private link, or a buyer the owner verified (when that is switched on).
        $unlocked = app()->bound('session.store') ? (array) session('unlocked_islands', []) : [];
        $verified = app()->bound('auth') && auth()->user()?->verified_buyer_at !== null && app(PanelSettings::class)->verified_buyers_see_private;

        return $query->where('status', 'live')->when(! $verified, fn ($query) => $query->where(fn ($q) => $q->where($q->qualifyColumn('is_private'), false)->orWhereIn($q->qualifyColumn('id'), $unlocked)));
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(Host::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_code', 'code');
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class);
    }

    public function availability(): HasMany
    {
        return $this->hasMany(IslandAvailability::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function favouritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favourites')->withTimestamps();
    }
}
