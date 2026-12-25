<?php

namespace App\Console\Commands;

use App\Actions\Islands\SearchIslands;
use App\Http\Controllers\Web\IslandController;
use App\Http\Controllers\Web\CountryController;
use App\Models\Country;
use App\Models\CountryGuide;
use App\Models\Host;
use App\Models\Island;
use App\Models\Page;
use App\Support\IslandVocab;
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
        foreach (array_keys(IslandVocab::ISLAND_TYPES) as $type) {
            $sitemap->add(Url::create(route('islands.type', $type)));
        }
        foreach (IslandController::BUDGETS as $budget) {
            $sitemap->add(Url::create(route('islands.under', $budget)));
        }
        Country::whereHas('islands', fn ($q) => $q->live())->each(function ($c) use ($sitemap) {
            $sitemap->add(Url::create(route('countries.show', strtolower($c->code))));
            $sitemap->add(Url::create(route('islands.index', ['country' => $c->code])));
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
        Island::live()->each(fn (Island $i) => $sitemap->add(Url::create(route('islands.show', $i->slug))->setLastModificationDate($i->updated_at)->setPriority(0.8)));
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
                $tag->addAlternate($tag->url.'?lang='.$code, $code);
            }
        }
        $sitemap->writeToFile(public_path('sitemap.xml'));
        $this->info('Sitemap written.');

        return self::SUCCESS;
    }
}
