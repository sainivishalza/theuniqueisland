<?php

namespace App\Models;

use App\Notifications\IslandStatusChanged;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

class Island extends Model implements HasMedia
{
    use HasFactory, HasTranslations, InteractsWithMedia, LogsActivity;

    public array $translatable = ['title', 'tagline', 'description'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amenities' => 'array',
            'is_featured' => 'boolean',
            'is_verified' => 'boolean',
            'verification' => 'array',
            'verified_at' => 'datetime',
            'is_demo' => 'boolean',
            'published_at' => 'datetime',
            'expiry_warned_at' => 'datetime',
            'expires_at' => 'datetime',
            'sale_price' => 'decimal:2',
            'rent_price_night' => 'decimal:2',
            'rent_price_week' => 'decimal:2',
            'area_ha' => 'decimal:2',
        ];
    }

    /** The "Verified" badge is earned, never set by hand: the admin must have seen the documents AND spoken to the host. */
    public const VERIFICATION_CHECKS = ['documents_seen' => 'Ownership documents seen and look genuine', 'host_called' => 'Spoke to the host (call or video)', 'site_visit' => 'Site visited or independently confirmed (optional extra)'];

    protected static function booted(): void
    {
        static::saving(function (Island $island) {
            $checks = (array) $island->verification;
            $verified = in_array('documents_seen', $checks, true) && in_array('host_called', $checks, true); // a list of ticked check keys
            $island->is_verified = $verified;
            $island->verified_at = $verified ? ($island->verified_at ?? now()) : null;
        });

        static::updated(function (Island $island) {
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
        // Ownership documents are private: stored off the public disk and served only to the owner and admins.
        $this->addMediaCollection('documents')->useDisk('local');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')->width(400)->format('webp')->performOnCollections('photos')->nonQueued();
        $this->addMediaConversion('card')->width(800)->format('webp')->performOnCollections('photos')->nonQueued();
        $this->addMediaConversion('hero')->width(1600)->format('webp')->performOnCollections('photos')->nonQueued();
    }

    /** Adds `rating_avg` and `rating_count` (approved reviews only) as columns, so listing pages need no extra queries per island. */
    public function scopeWithRating(Builder $query): Builder
    {
        $approved = fn ($q) => $q->where('status', 'approved');

        return $query->withAvg(['reviews as rating_avg' => $approved], 'rating')->withCount(['reviews as rating_count' => $approved]);
    }

    public function scopeLive(Builder $query): Builder
    {
        return $query->where('status', 'live');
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
