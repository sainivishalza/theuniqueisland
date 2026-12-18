<?php

namespace App\Http\Resources\V1;

use App\Models\Island;
use App\Support\Tour;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

/** @mixin Island */
class IslandResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user('sanctum');
        $privileged = $user && ($user->hasAnyRole(['super_admin', 'admin']) || ($user->host && $user->host->id === $this->host_id));

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->getTranslation('title', 'en'),
            'tagline' => $this->getTranslation('tagline', 'en'),
            'description' => $this->getTranslation('description', 'en'),
            'listing_type' => $this->listing_type,
            'country' => $this->whenLoaded('country', fn () => $this->country ? ['code' => $this->country->code, 'name' => $this->country->name] : null),
            'region' => $this->region,
            'location' => ['lat' => $this->lat !== null ? (float) $this->lat : null, 'lng' => $this->lng !== null ? (float) $this->lng : null, 'nearest_city' => $this->nearest_city, 'distance_to_city_km' => $this->distance_to_city_km !== null ? (float) $this->distance_to_city_km : null],
            'area_ha' => $this->area_ha !== null ? (float) $this->area_ha : null,
            'island_type' => $this->island_type,
            'ownership_type' => $this->ownership_type,
            'lease_years' => $this->lease_years,
            'prices' => [
                'sale' => $this->sale_price ? ['amount' => (float) $this->sale_price, 'currency' => $this->sale_currency] : null,
                'rent' => $this->rent_price_night ? ['per_night' => (float) $this->rent_price_night, 'per_week' => $this->rent_price_week ? (float) $this->rent_price_week : null, 'currency' => $this->rent_currency] : null,
            ],
            'min_nights' => $this->min_nights,
            'max_guests' => $this->max_guests,
            'bedrooms' => $this->bedrooms,
            'bathrooms' => $this->bathrooms,
            'amenities' => $this->amenities ?? [],
            'video_url' => $this->video_url,
            'tour' => (function () {
                $t = app(Tour::class)->for($this->resource);

                return ['modes' => $t['modes'], 'panoramas' => collect($t['panoramas'])->map(fn ($p) => Arr::only($p, ['id', 'label', 'preview', 'url', 'hotspots']))->all(), 'video_url' => $t['video']['url'] ?? null, 'model_url' => $t['model']['url'] ?? null, 'story' => $t['story']];
            })(),
            'rent_price_month' => $this->rent_price_month !== null ? (float) $this->rent_price_month : null,
            'site_visited_on' => $this->site_visited_on?->toDateString(),
            'access' => ['nearest_airport' => $this->nearest_airport, 'airport_distance_km' => $this->airport_distance_km !== null ? (float) $this->airport_distance_km : null, 'boat_access' => $this->boat_access, 'climate' => $this->climate],
            'is_featured' => $this->is_featured,
            'is_verified' => $this->is_verified,
            'photos' => $this->whenLoaded('media', fn () => $this->getMedia('photos')->map(fn ($m) => [
                'thumb' => url($m->getUrl('thumb')), 'card' => url($m->getUrl('card')), 'hero' => url($m->getUrl('hero')), 'alt' => $m->getCustomProperty('alt'),
            ])->values()),
            'host' => $this->whenLoaded('host', fn () => $this->host ? ['id' => $this->host->id, 'display_name' => $this->host->display_name, 'verified' => $this->host->verified_at !== null] : null),
            'url' => route('islands.show', $this->slug),
            'published_at' => $this->published_at?->toIso8601String(),
            // Only the owner and admins see moderation fields.
            'status' => $this->when($privileged, $this->status),
            'views' => $this->when($privileged, $this->views),
        ];
    }
}
