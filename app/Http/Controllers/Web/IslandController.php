<?php

namespace App\Http\Controllers\Web;

use App\Actions\Islands\SearchIslands;
use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Island;
use App\Settings\SiteSettings;
use App\Support\Currency;
use App\Support\IslandMatch;
use App\Support\IslandVocab;
use App\Support\Tour;
use App\Support\Valuation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class IslandController extends Controller
{
    /** Budgets (in dollars) that get their own "islands under X" page. */
    public const BUDGETS = ['100000', '250000', '500000', '1000000', '2000000', '5000000', '10000000'];

    public function index(Request $request, SearchIslands $search, ?string $listing = null)
    {
        return $this->render($request, $search, $listing);
    }

    /** /islands/type/lake: the same search with one island type preset, with its own title for search engines. */
    public function byType(Request $request, SearchIslands $search, string $type)
    {
        $label = IslandVocab::ISLAND_TYPES[$type];

        return $this->render($request, $search, null, ['island_type' => $type], "{$label} private islands", "Browse {$label} private islands for sale and rent, with ownership details and verified hosts.");
    }

    /** /buy/under/500000: islands for sale up to a budget. */
    public function underBudget(Request $request, SearchIslands $search, string $amount)
    {
        $price = Currency::format((float) $amount, 'USD');

        return $this->render($request, $search, 'sale', ['max_price' => (int) round(Currency::convert((float) $amount, 'USD'))], "Private islands for sale under {$price}", "Private islands for sale up to {$price}: prices, size, ownership type and location.");
    }

    /** /countries/bs/under/1000000: islands for sale in one country up to a price. Empty combinations do not exist. */
    /** One kind of island in one country, e.g. lake islands in Canada. */
    public function countryType(Request $request, SearchIslands $search, string $code, string $type)
    {
        $country = Country::where('code', strtoupper($code))->firstOrFail();
        abort_unless(Island::live()->where('is_private', false)->where('country_code', $country->code)->where('island_type', $type)->exists(), 404);
        $label = __(IslandVocab::ISLAND_TYPES[$type]);

        return $this->render($request, $search, null, ['country' => $country->code, 'island_type' => $type],
            __(':type islands in :country', ['type' => $label, 'country' => $country->name]),
            __(':type islands listed in :country, with asking prices and ownership notes.', ['type' => $label, 'country' => $country->name]));
    }

    public function countryUnder(Request $request, SearchIslands $search, string $code, string $amount)
    {
        $country = Country::where('code', strtoupper($code))->firstOrFail();
        abort_unless(app(SearchIslands::class)->query(['listing' => 'sale', 'country' => $country->code, 'max_price' => (int) $amount, 'price_currency' => 'USD'])->exists(), 404);
        $price = Currency::format((float) $amount, 'USD');

        return $this->render($request, $search, 'sale', ['country' => $country->code, 'max_price' => (int) round(Currency::convert((float) $amount, 'USD'))], "Private islands for sale in {$country->name} under {$price}", "Private islands for sale in {$country->name} up to {$price}: size, ownership type and location.");
    }

    /** @param array<string, mixed> $preset */
    private function render(Request $request, SearchIslands $search, ?string $listing, array $preset = [], ?string $heading = null, ?string $intro = null)
    {
        $filters = $request->validate(SearchIslands::rules() + ['partial' => 'nullable|boolean']);
        $filters = array_merge($filters, $preset);
        $filters['listing'] = $listing;
        unset($filters['partial']);

        $islands = $search($filters);

        // htmx infinite scroll requests only need the next batch of cards.
        if ($request->boolean('partial')) {
            return view('islands.partials.cards', compact('islands'));
        }

        return view('islands.index', [
            'islands' => $islands,
            'listing' => $listing,
            'landingHeading' => $heading,
            'landingIntro' => $intro,
            'filters' => $filters,
            'countries' => Country::withIslands($listing),
            'markers' => $this->mapMarkers($search->query($filters)),
        ]);
    }

    public function count(Request $request, SearchIslands $search): JsonResponse
    {
        $filters = $request->validate(SearchIslands::rules());

        return response()->json(['count' => $search->query($filters)->reorder()->count()]);
    }

    /** The pins for the map view, each with a small photo that is shown when the pin is hovered. */
    private function mapMarkers(Builder $query): Collection
    {
        $islands = $query->whereNotNull('lat')->whereNotNull('lng')->setEagerLoads([])->reorder()->limit(500)->get(['id', 'slug', 'title', 'lat', 'lng', 'ownership_type', 'sale_price', 'sale_currency']);
        $photos = Media::query()->where('model_type', (new Island)->getMorphClass())->whereIn('model_id', $islands->pluck('id'))->where('collection_name', 'photos')->orderBy('order_column')->get()->unique('model_id')->keyBy('model_id');

        return $islands->map(fn ($i) => [
            'slug' => $i->slug, 'title' => $i->getTranslation('title', 'en'), 'lat' => (float) $i->lat, 'lng' => (float) $i->lng,
            'price' => $i->sale_price ? Currency::format((float) $i->sale_price, $i->sale_currency) : null,
            'img' => ($m = $photos->get($i->id)) && $m->hasGeneratedConversion('thumb') ? $m->getUrl('thumb') : null,
            'own' => match ($i->ownership_type) {
                'freehold', 'torrens_title' => 'title', 'leasehold' => 'lease', default => 'other'
            },
        ])->values();
    }

    /** A small self-contained card of one island that a host or partner can put on their own website in an iframe. */
    public function embed(string $slug)
    {
        $island = Island::live()->where('slug', $slug)->with(['country', 'host', 'media'])->firstOrFail();
        $cover = $island->getFirstMedia('photos')?->getUrl('card') ?: null;

        return response()->view('embed.island', ['island' => $island, 'cover' => $cover, 'siteName' => app(SiteSettings::class)->site_name]);
    }

    /** A calendar feed of the dates that are NOT available (no names, no enquiries), for hosts to show in their own calendar app. */
    public function calendar(string $slug)
    {
        $island = Island::live()->where('slug', $slug)->firstOrFail();
        $title = str_replace(['\\', ';', ',', "\n"], ['\\\\', '\\;', '\\,', ' '], $island->getTranslation('title', 'en'));

        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//The Unique Island//Availability//EN', 'CALSCALE:GREGORIAN', "X-WR-CALNAME:{$title} (unavailable dates)"];
        foreach ($island->availability()->orderBy('date_from')->get() as $block) {
            array_push($lines, 'BEGIN:VEVENT', "UID:block-{$block->id}@".parse_url(config('app.url'), PHP_URL_HOST), 'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
                'DTSTART;VALUE=DATE:'.$block->date_from->format('Ymd'), 'DTEND;VALUE=DATE:'.$block->date_to->copy()->addDay()->format('Ymd'), 'SUMMARY:Unavailable', 'TRANSP:OPAQUE', 'END:VEVENT');
        }
        $lines[] = 'END:VCALENDAR';

        return response(implode("\r\n", $lines)."\r\n", 200, ['Content-Type' => 'text/calendar; charset=utf-8', 'Content-Disposition' => 'inline; filename="'.$island->slug.'.ics"', 'Cache-Control' => 'public, max-age=900']);
    }

    public function show(string $slug)
    {
        $island = Island::live()->where('slug', $slug)
            ->with(['host.user', 'host.media', 'country', 'media', 'availability', 'priceChanges', 'questions', 'seasonalPrices', 'reviews' => fn ($q) => $q->where('status', 'approved')->with('user')])
            ->firstOrFail();

        // A shared link like ?ref=newsletter is remembered, so an enquiry can say where the visitor came from.
        if (is_string($ref = request()->query('ref')) && preg_match('/^[a-z0-9_-]{2,40}$/i', $ref)) {
            session(['ref' => $ref]);
        }

        $similar = Island::live()->forCards()->where('id', '!=', $island->id)
            ->where('country_code', $island->country_code)->with(['country', 'media'])->take(3)->get();

        $valuation = $island->sale_price ? app(Valuation::class)->estimate($island) : null;

        $tour = app(Tour::class)->for($island);

        // A visitor arriving from "Find my island" brings their wishes in the address; anything that does not validate is ignored.
        $wishes = Validator::make(request()->query(), ['listing' => 'in:sale,rent', 'budget' => 'numeric|min:0', 'min_area' => 'numeric|min:0', 'island_type' => IslandVocab::in('ISLAND_TYPES'), 'airport_km' => 'numeric|min:0', 'freehold' => 'boolean', 'amenities' => 'array', 'amenities.*' => 'string'])->valid();
        $fit = $wishes ? app(IslandMatch::class)->scoreFor($island, $wishes) : null;

        $response = response()->view('islands.show', compact('island', 'similar', 'valuation', 'tour', 'fit'));

        // Only a signed-out visitor's copy may be kept for offline use: a signed-in page contains that person's name and saved state.
        return auth()->check() ? $response : $response->header('X-Offline-OK', '1');
    }
}
