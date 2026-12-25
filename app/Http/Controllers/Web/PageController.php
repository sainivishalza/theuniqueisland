<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\CountryGuide;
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

    /** With ?country=XX and an approved buying guide that has cost figures from a partner firm, the fees start filled in for that country. */
    public function costCalculator()
    {
        $code = is_string(request('country')) ? strtoupper(substr(request('country'), 0, 2)) : null;
        $guide = CountryGuide::approvedFor($code);

        return view('pages.cost-calculator', [
            'guide' => $guide && ($guide->legal_fee_percent !== null || $guide->transfer_tax_percent !== null) ? $guide : null,
            'countries' => Country::whereIn('code', CountryGuide::approved()->where(fn ($q) => $q->whereNotNull('legal_fee_percent')->orWhereNotNull('transfer_tax_percent'))->select('country_code'))->orderBy('name')->get(['code', 'name']),
        ]);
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
