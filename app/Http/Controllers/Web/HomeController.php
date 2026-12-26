<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Island;
use App\Models\Page;
use App\Models\Testimonial;
use App\Settings\SiteSettings;

class HomeController extends Controller
{
    public function __invoke(SiteSettings $site)
    {
        // The picture shown when the home page is shared: the site's hero picture, else a listing photo.
        $share = $site->hero_image ?: Island::live()->whereHas('media', fn ($q) => $q->where('collection_name', 'photos'))->latest('published_at')->first()?->getFirstMediaUrl('photos', 'hero');

        $week = $site->island_of_week ? Island::live()->forCards()->with(['country', 'media'])->find($site->island_of_week) : null;

        return view('home', [
            'weekIsland' => $week,
            // The Rent switch appears once there is a real island to rent; demo listings do not count.
            'hasRentals' => Island::live()->where('is_demo', false)->whereIn('listing_type', ['rent', 'both'])->exists(),
            'searchCountries' => ['sale' => Country::withIslands('sale'), 'rent' => Country::withIslands('rent')],
            'image' => $share ? url($share) : null,
            'sections' => $site->home_sections,
            'featured' => Island::live()->forCards()->featuredAnyWay()->with(['country', 'media'])->latest('published_at')->take(8)->get(),
            'justListed' => Island::live()->forCards()->where('published_at', '>=', now()->subDays(30))->with(['country', 'media'])->latest('published_at')->take(4)->get(),
            'destinations' => Country::withCount(['islands' => fn ($q) => $q->live()])->whereHas('islands', fn ($q) => $q->live())->orderByDesc('islands_count')->take(8)->get(),
            // The hero shows a real listing photo (featured first); destination tiles show one photo per country.
            'heroIsland' => Island::live()->whereHas('media', fn ($q) => $q->where('collection_name', 'photos'))->with('media')->orderBy('is_demo')->orderByDesc('is_featured')->latest()->first(),
            // The newest listing with a photo in each country, so no destination is left blank however many listings there are.
            'destinationPhotos' => Island::whereIn('id', Island::live()->whereHas('media', fn ($q) => $q->where('collection_name', 'photos'))->selectRaw('max(id)')->groupBy('country_code'))->with('media')->get()->mapWithKeys(fn (Island $i) => [$i->country_code => ['card' => $i->getFirstMediaUrl('photos', 'card'), 'thumb' => $i->getFirstMediaUrl('photos', 'thumb')]])->all(),
            'homeBlocks' => Page::where('slug', 'home')->where('is_published', true)->value('blocks'),
            'heroVideo' => $site->hero_video,
            'guides' => Page::where('kind', 'guide')->where('is_published', true)->latest()->take(3)->get(),
            'news' => Page::where('kind', 'news')->where('is_published', true)->latest()->take(3)->get(),
            'testimonials' => Testimonial::latest()->take(3)->get(),
            'stats' => [
                'Islands' => Island::live()->where('is_demo', false)->count(),
                'Countries' => Island::live()->where('is_demo', false)->distinct('country_code')->count('country_code'),
                'Hectares' => (int) Island::live()->where('is_demo', false)->sum('area_ha'),
            ],
        ]);
    }
}
