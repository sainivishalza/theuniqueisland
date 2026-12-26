<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Page;

class GuideController extends Controller
{
    public function index()
    {
        return view('guides.index', ['guides' => Page::where('kind', 'guide')->where('is_published', true)->latest()->get()]);
    }

    public function show(string $slug)
    {
        $guide = Page::where('kind', 'guide')->where('is_published', true)->where('slug', $slug)->firstOrFail();
        $text = $guide->inLocale(app()->getLocale());
        if (! $text->is($guide)) {
            $guide->blocks = $text->blocks;
            $guide->meta_title = null;
            $guide->meta_description = $text->meta_description ?: $guide->meta_description;
            $guide->setTranslation('title', app()->getLocale(), $text->getTranslation('title', 'en'));
        }

        $related = Page::where('kind', 'guide')->where('is_published', true)->where('id', '!=', $guide->id)->latest()->take(3)->get();

        // Countries the guide is about, by name in its English title or address.
        $about = strtolower($guide->getTranslation('title', 'en').' '.str_replace('-', ' ', $guide->slug));
        $countries = Country::whereHas('islands', fn ($q) => $q->where('status', 'live')->where('is_private', false))->get(['code', 'name'])
            ->filter(fn (Country $c) => preg_match('/\b'.preg_quote(strtolower($c->name), '/').'\b/', $about))->take(3);

        return view('guides.show', ['guide' => $guide, 'related' => $related, 'countries' => $countries]);
    }
}
