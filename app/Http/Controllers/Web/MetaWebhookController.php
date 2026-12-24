<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Support\Channels\Meta;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Meta calls this address with new Facebook and Instagram messages and comments. Only calls signed with the app secret are read. */
class MetaWebhookController extends Controller
{
    public function verify(Request $request, Meta $meta): Response
    {
        $token = $meta->settings()->verify_token;
        abort_unless($request->query('hub_mode') === 'subscribe' && filled($token) && hash_equals((string) $token, (string) $request->query('hub_verify_token')), 403);

        return response((string) $request->query('hub_challenge'), 200, ['Content-Type' => 'text/plain']);
    }

    public function receive(Request $request, Meta $meta): Response
    {
        abort_unless($meta->signatureValid($request->getContent(), $request->header('X-Hub-Signature-256')), 403);
        $meta->receive((array) $request->json()->all());

        return response('', 200);
    }
}
