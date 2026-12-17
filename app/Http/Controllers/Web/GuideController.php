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
        return view('guides.show', ['guide' => Page::where('kind', 'guide')->where('is_published', true)->where('slug', $slug)->firstOrFail()]);
    }
}
