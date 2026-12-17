<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\Page;

class PageController extends Controller
{
    public const STATIC = ['about', 'contact', 'terms', 'privacy'];

    /** CMS pages win over the built-in static pages, so admins can override About, Terms and so on. */
    public function show(string $slug)
    {
        $cms = Page::where('slug', $slug)->where('kind', 'page')->where('is_published', true)->first();
        if ($cms) {
            return view('pages.cms', ['page' => $cms]);
        }

        abort_unless(in_array($slug, self::STATIC, true), 404);

        return view("pages.{$slug}");
    }

    public function costCalculator()
    {
        return view('pages.cost-calculator');
    }

    public function howWeVerify()
    {
        return view('pages.how-we-verify');
    }

    public function faq()
    {
        return view('pages.faq', ['faqs' => Faq::orderBy('sort')->get()]);
    }
}
