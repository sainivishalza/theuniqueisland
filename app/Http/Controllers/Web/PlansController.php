<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Plan;

class PlansController extends Controller
{
    public function __invoke()
    {
        return view('pages.plans', ['plans' => Plan::where('is_active', true)->orderBy('sort')->orderBy('price')->get(), 'allFree' => Plan::allFree()]);
    }
}
