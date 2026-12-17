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
        return view('home', [
            'sections' => $site->home_sections,
            'featured' => Island::live()->withRating()->where('is_featured', true)->with(['country', 'media'])->latest('published_at')->take(8)->get(),
            'destinations' => Country::withCount(['islands' => fn ($q) => $q->live()])->whereHas('islands', fn ($q) => $q->live())->orderByDesc('islands_count')->take(8)->get(),
            'homeBlocks' => Page::where('slug', 'home')->where('is_published', true)->value('blocks'),
            'heroVideo' => $site->hero_video,
            'guides' => Page::where('kind', 'guide')->where('is_published', true)->latest()->take(3)->get(),
            'testimonials' => Testimonial::latest()->take(3)->get(),
            'stats' => [
                'Islands' => Island::live()->count(),
                'Countries' => Island::live()->distinct('country_code')->count('country_code'),
                'Hectares' => (int) Island::live()->sum('area_ha'),
            ],
        ]);
    }
}
