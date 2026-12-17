<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Support\Currency;
use Illuminate\Http\Request;

class CurrencyController extends Controller
{
    public function __invoke(Request $request, string $code)
    {
        abort_unless(in_array($code, Currency::SUPPORTED, true), 404);
        session(['currency' => $code]);

        return back();
    }
}
