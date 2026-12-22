<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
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

        return view('guides.show', ['guide' => $guide, 'related' => $related]);
    }
}
