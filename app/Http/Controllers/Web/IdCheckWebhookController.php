<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Support\Verification\IdCheck;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Sumsub or Onfido sends the result of a seller's ID check here. Only calls signed with the saved webhook secret are read. */
class IdCheckWebhookController extends Controller
{
    public function __invoke(Request $request, string $provider, IdCheck $check): Response
    {
        $headers = array_change_key_case(array_map(fn ($v) => is_array($v) ? ($v[0] ?? '') : $v, $request->headers->all()), CASE_LOWER);
        abort_unless($check->signatureValid($provider, $request->getContent(), $headers), 403);
        $check->receive($provider, (array) $request->json()->all());

        return response('', 200);
    }
}
