<?php

namespace App\Console\Commands;

use App\Models\Host;
use App\Models\Island;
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
        Island::live()->each(fn (Island $i) => $sitemap->add(Url::create(route('islands.show', $i->slug))->setLastModificationDate($i->updated_at)));
        Host::where('status', 'approved')->each(fn (Host $h) => $sitemap->add(Url::create(route('hosts.show', $h))));

        $sitemap->writeToFile(public_path('sitemap.xml'));
        $this->info('Sitemap written.');

        return self::SUCCESS;
    }
}
