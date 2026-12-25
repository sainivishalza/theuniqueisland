<?php

namespace App\Actions\Islands;

use App\Models\Island;
use App\Support\Currency;
use App\Support\IslandVocab;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

/** Single source of truth for island filtering; reused by the web UI and (Phase 4) the API. */
class SearchIslands
{
    public const SORTS = ['featured', 'newest', 'price_asc', 'price_desc', 'size_desc', 'ppha_asc'];

    /**
     * Validation rules for the filter parameters, shared by the website and the API so the two cannot disagree.
     *
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'listing' => ['nullable', Rule::in(['sale', 'rent'])],
            'q' => 'nullable|string|max:80', 'country' => 'nullable|string|size:2', 'region' => 'nullable|string|max:120',
            'min_price' => 'nullable|numeric|min:0', 'max_price' => 'nullable|numeric|min:0',
            'price_currency' => ['nullable', Rule::in(Currency::SUPPORTED)],
            'min_ha' => 'nullable|numeric|min:0', 'max_ha' => 'nullable|numeric|min:0',
            'island_type' => ['nullable', IslandVocab::in('ISLAND_TYPES')],
            'ownership_type' => ['nullable', IslandVocab::in('OWNERSHIP_TYPES')],
            'amenities' => 'nullable|array', 'amenities.*' => ['string', IslandVocab::in('AMENITIES')],
            'guests' => 'nullable|integer|min:1',
            'max_airport_km' => 'nullable|numeric|min:0|max:20000',
            'max_airport_minutes' => 'nullable|integer|min:1|max:6000',
            'tour' => 'nullable|boolean',
            'bbox' => ['nullable', 'regex:/^-?\\d{1,3}(\\.\\d+)?(,-?\\d{1,3}(\\.\\d+)?){3}$/'], // south,west,north,east
            'check_in' => 'nullable|date', 'check_out' => 'nullable|date|after:check_in',
            'sort' => ['nullable', Rule::in(self::SORTS)],
        ];
    }

    /** @param array<string, mixed> $f */
    public function query(array $f): Builder
    {
        $rent = ($f['listing'] ?? null) === 'rent';
        $priceColumn = $rent ? 'rent_price_night' : 'sale_price';
        // Amounts typed by a visitor are in the currency they chose; each listing's price is converted to it before comparing.
        [$price, $rates] = Currency::priceSql($priceColumn, $rent ? 'rent_currency' : 'sale_currency', $f['price_currency'] ?? Currency::current());

        $query = Island::query()->live()->forCards()->with(['host', 'country', 'media']);

        if ($f['listing'] ?? null) {
            $query->whereIn('listing_type', [$f['listing'], 'both']);
        }

        $query->when($f['q'] ?? null, fn (Builder $q, string $term) => $q->where(function (Builder $q) use ($term) {
            $q->where('title', 'like', "%{$term}%")->orWhere('region', 'like', "%{$term}%")->orWhere('nearest_city', 'like', "%{$term}%");
        }))
            ->when($f['country'] ?? null, fn (Builder $q, string $c) => $q->where('country_code', strtoupper($c)))
            ->when($f['region'] ?? null, fn (Builder $q, string $r) => $q->where('region', $r))
            ->when($f['min_price'] ?? null, fn (Builder $q, $v) => $q->whereNotNull($priceColumn)->whereRaw("{$price} >= ? + 0", [...$rates, (float) $v]))
            ->when($f['max_price'] ?? null, fn (Builder $q, $v) => $q->whereNotNull($priceColumn)->whereRaw("{$price} <= ? + 0", [...$rates, (float) $v]))
            ->when($f['min_ha'] ?? null, fn (Builder $q, $v) => $q->where('area_ha', '>=', $v))
            ->when($f['max_ha'] ?? null, fn (Builder $q, $v) => $q->where('area_ha', '<=', $v))
            ->when($f['island_type'] ?? null, fn (Builder $q, string $v) => $q->where('island_type', $v))
            ->when($f['ownership_type'] ?? null, fn (Builder $q, string $v) => $q->where('ownership_type', $v))
            ->when($f['guests'] ?? null, fn (Builder $q, $v) => $q->where('max_guests', '>=', $v))
            ->when($f['tour'] ?? null, fn (Builder $q) => $q->hasTour())
            ->when($f['max_airport_minutes'] ?? null, fn (Builder $q, $v) => $q->whereNotNull('airport_minutes')->where('airport_minutes', '<=', $v))
            ->when($f['max_airport_km'] ?? null, fn (Builder $q, $v) => $q->whereNotNull('airport_distance_km')->where('airport_distance_km', '<=', $v))
            ->when($this->box($f['bbox'] ?? null), fn (Builder $q, array $b) => $q->whereBetween('lat', [$b[0], $b[2]])->whereBetween('lng', [$b[1], $b[3]]));

        foreach ((array) ($f['amenities'] ?? []) as $amenity) {
            $query->whereJsonContains('amenities', $amenity);
        }

        if (($f['check_in'] ?? null) && ($f['check_out'] ?? null)) {
            $query->whereDoesntHave('availability', fn (Builder $q) => $q
                ->where('date_from', '<=', $f['check_out'])->where('date_to', '>=', $f['check_in']));
        }

        if (isset($f['near_lat'], $f['near_lng'], $f['radius_km'])) {
            // Bounding box (not exact circle), cheap and index-friendly.
            $dLat = $f['radius_km'] / 111;
            $dLng = $f['radius_km'] / (111 * max(0.1, cos(deg2rad((float) $f['near_lat']))));
            $query->whereBetween('lat', [$f['near_lat'] - $dLat, $f['near_lat'] + $dLat])
                ->whereBetween('lng', [$f['near_lng'] - $dLng, $f['near_lng'] + $dLng]);
        }

        match ($f['sort'] ?? 'featured') {
            'newest' => $query->latest('published_at'),
            'price_asc' => $query->orderByRaw("{$price} asc", $rates),
            'price_desc' => $query->orderByRaw("{$price} desc", $rates),
            'size_desc' => $query->orderByDesc('area_ha'),
            'ppha_asc' => $query->whereNotNull('sale_price')->where('area_ha', '>', 0)->orderByRaw(Currency::priceSql('sale_price', 'sale_currency', 'USD')[0].' / area_ha', Currency::priceSql('sale_price', 'sale_currency', 'USD')[1]),
            default => $query->orderByRaw('(is_featured = 1 or coalesce(plan_featured, 0) = 1) desc')->latest('published_at'),
        };

        return $query;
    }

    /** @return array{0: float, 1: float, 2: float, 3: float}|null south, west, north, east of a drawn area, or null when absent or impossible */
    private function box(?string $bbox): ?array
    {
        if (! $bbox) {
            return null;
        }

        [$s, $w, $n, $e] = array_map('floatval', explode(',', $bbox));

        return ($s >= -90 && $n <= 90 && $s < $n && $w >= -180 && $e <= 180 && $w < $e) ? [$s, $w, $n, $e] : null;
    }

    /** @param array<string, mixed> $filters */
    public function __invoke(array $filters, int $perPage = 12): LengthAwarePaginator
    {
        return $this->query($filters)->paginate($perPage)->withQueryString();
    }
}
