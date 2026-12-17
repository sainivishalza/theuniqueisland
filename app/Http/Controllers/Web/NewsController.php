<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Page;

/** News and announcements: CMS pages of kind `news`, newest first. */
class NewsController extends Controller
{
    public function index()
    {
        return view('news.index', ['posts' => Page::where('kind', 'news')->where('is_published', true)->latest()->paginate(12)]);
    }

    public function show(string $slug)
    {
        return view('news.show', ['post' => Page::where('kind', 'news')->where('is_published', true)->where('slug', $slug)->firstOrFail()]);
    }
}
