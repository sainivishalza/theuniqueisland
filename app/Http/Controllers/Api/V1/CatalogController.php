<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\CountryResource;
use App\Http\Resources\V1\HostResource;
use App\Http\Resources\V1\PageResource;
use App\Models\Country;
use App\Models\Host;
use App\Models\Page;
use App\Settings\SiteSettings;

class CatalogController extends Controller
{
    /** Countries that have at least one live island. */
    public function countries()
    {
        return CountryResource::collection(Country::withCount(['islands' => fn ($q) => $q->live()])->whereHas('islands', fn ($q) => $q->live())->orderBy('name')->get());
    }

    /** Approved hosts. */
    public function hosts()
    {
        return HostResource::collection(Host::where('status', 'approved')->withCount(['islands' => fn ($q) => $q->live()])->paginate(20));
    }

    public function host(int $id)
    {
        return new HostResource(Host::where('status', 'approved')->withCount(['islands' => fn ($q) => $q->live()])->findOrFail($id));
    }

    /** A published CMS page by slug. */
    public function page(string $slug)
    {
        return new PageResource(Page::where('kind', 'page')->where('is_published', true)->where('slug', $slug)->firstOrFail());
    }

    public function guides()
    {
        return PageResource::collection(Page::where('kind', 'guide')->where('is_published', true)->latest()->paginate(20));
    }

    public function guide(string $slug)
    {
        return new PageResource(Page::where('kind', 'guide')->where('is_published', true)->where('slug', $slug)->firstOrFail());
    }

    /** Settings that are safe to expose publicly. */
    public function settings(SiteSettings $s)
    {
        return response()->json(['data' => [
            'site_name' => $s->site_name, 'logo' => $s->logo, 'favicon' => $s->favicon,
            'colors' => ['navy' => $s->color_navy, 'teal' => $s->color_teal, 'sand' => $s->color_sand, 'gold' => $s->color_gold],
            'contact_email' => $s->contact_email, 'whatsapp' => $s->whatsapp, 'default_currency' => $s->default_currency, 'fx_rates' => $s->fx_rates,
            'social' => ['facebook' => $s->facebook, 'instagram' => $s->instagram, 'youtube' => $s->youtube],
            'home_sections' => $s->home_sections,
        ]]);
    }
}
