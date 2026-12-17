<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Faq;

class PageController extends Controller
{
    public const STATIC = ['about', 'contact', 'terms', 'privacy'];

    public function show(string $page)
    {
        abort_unless(in_array($page, self::STATIC, true), 404);

        return view("pages.{$page}");
    }

    public function faq()
    {
        return view('pages.faq', ['faqs' => Faq::orderBy('sort')->get()]);
    }
}
