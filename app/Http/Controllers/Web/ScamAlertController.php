<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ScamAlert;

class ScamAlertController extends Controller
{
    public function __invoke()
    {
        return view('pages.scam-alerts', ['alerts' => ScamAlert::where('is_published', true)->latest()->get()]);
    }
}
