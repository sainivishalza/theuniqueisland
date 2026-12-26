<?php

namespace App\Console\Commands;

use App\Actions\Islands\SearchIslands;
use App\Http\Controllers\Web\CountryController;
use App\Http\Controllers\Web\IslandController;
use App\Models\Country;
use App\Models\CountryGuide;
use App\Models\Host;
use App\Models\Island;
use App\Models\Page;
use App\Support\IslandVocab;
use App\Support\Seo\PageAddress;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

#[Signature('sitemap:generate')]
#[Description('Write public/sitemap.xml with static pages, islands and hosts')]
class GenerateSitemap extends Command
{
    public function handle(): int
    {
        $sitemap = Sitemap::create();

        foreach (['/', '/islands', '/buy', '/rent', '/hosts', '/faq', '/about', '/contact', '/terms', '/privacy'] as $path) {
            $sitemap->add(Url::create(url($path)));
        }
        $sitemap->add(Url::create(route('countries.index')));
        $sitemap->add(Url::create(route('cost-calculator')));
        $sitemap->add(Url::create(route('plans')));
        $sitemap->add(Url::create(route('due-diligence')));
        $sitemap->add(Url::create(route('matchmaker')));
        $sitemap->add(Url::create(route('island-prices')));
        foreach (array_keys(IslandVocab::ISLAND_TYPES) as $type) {
            $sitemap->add(Url::create(route('islands.type', $type)));
        }
        foreach (IslandController::BUDGETS as $budget) {
            $sitemap->add(Url::create(route('islands.under', $budget)));
        }
        Country::whereHas('islands', fn ($q) => $q->live())->each(function ($c) use ($sitemap) {
            $sitemap->add(Url::create(route('countries.show', strtolower($c->code))));
            $sitemap->add(Url::create(route('islands.index', ['country' => $c->code])));
            foreach (Island::live()->where('is_private', false)->where('country_code', $c->code)->whereNotNull('island_type')->distinct()->pluck('island_type') as $type) {
                if (isset(IslandVocab::ISLAND_TYPES[$type])) {
                    $sitemap->add(Url::create(route('islands.country-type', [strtolower($c->code), $type]))->setPriority(0.6));
                }
            }
            foreach (CountryController::regions($c) as $region) {
                $sitemap->add(Url::create(route('countries.region', [strtolower($c->code), $region['slug']]))->setPriority(0.7));
            }
            if (CountryGuide::approvedFor($c->code)) {
                $sitemap->add(Url::create(route('buying-guides.show', strtolower($c->code))));
            }
        });
        Page::where('kind', 'guide')->where('is_published', true)->each(fn ($g) => $sitemap->add(Url::create(route('guides.show', $g->slug))->setLastModificationDate($g->updated_at)));
        Page::where('kind', 'news')->where('is_published', true)->each(fn ($n) => $sitemap->add(Url::create(route('news.show', $n->slug))->setLastModificationDate($n->updated_at)));
        Page::where('kind', 'page')->where('is_published', true)->where('slug', '!=', 'home')->each(fn ($p) => $sitemap->add(Url::create(route('page', $p->slug))));
        // Each island page lists up to five of its photos, so they can show in image search.
        Island::live()->with('media')->each(function (Island $i) use ($sitemap) {
            $url = Url::create(route('islands.show', $i->slug))->setLastModificationDate($i->updated_at)->setPriority(0.8);
            foreach ($i->getMedia('photos')->take(5) as $photo) {
                $url->addImage($photo->getUrl('hero'), (string) $i->getTranslation('title', 'en'));
            }
            $sitemap->add($url);
        });
        foreach (['market.report', 'investors', 'packages', 'island-events', 'residency', 'how-to-list', 'trip-planner', 'buyer-guide', 'press'] as $name) {
            $sitemap->add(Url::create(route($name))->setPriority(0.6));
        }
        // "A vs B" pages for the two most-viewed islands for sale in each country.
        Island::live()->where('is_demo', false)->whereNotNull('sale_price')->orderByDesc('views')->get(['id', 'slug', 'country_code'])->groupBy('country_code')
            ->each(function ($group) use ($sitemap) {
                if ($group->count() >= 2) {
                    $sitemap->add(Url::create(route('compare.versus', $group[0]->slug.'-vs-'.$group[1]->slug))->setPriority(0.5));
                }
            });
        Island::live()->where('story_enabled', true)->each(fn (Island $i) => $sitemap->add(Url::create(route('islands.story', $i->slug))->setLastModificationDate($i->updated_at)->setPriority(0.6)));
        Host::where('status', 'approved')->each(fn (Host $h) => $sitemap->add(Url::create(route('hosts.show', $h))));

        foreach (IslandController::BUDGETS as $budget) {
            foreach (app(SearchIslands::class)->query(['listing' => 'sale', 'max_price' => (int) $budget, 'price_currency' => 'USD'])->reorder()->distinct()->pluck('country_code') as $code) {
                $sitemap->add(Url::create(route('islands.country-under', [strtolower($code), $budget])));
            }
        }

        // Every address is also listed in each other language.
        foreach ($sitemap->getTags() as $tag) {
            foreach (array_diff(config('app.supported_locales'), ['en']) as $code) {
                $tag->addAlternate(PageAddress::in($tag->url, $code), PageAddress::hreflang($code));
            }
        }
        $sitemap->writeToFile(public_path('sitemap.xml'));
        $this->info('Sitemap written.');

        return self::SUCCESS;
    }
}
