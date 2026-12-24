<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Support\Channels\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Meta calls this address with new WhatsApp messages. Only calls signed with the app secret are read. */
class WhatsAppWebhookController extends Controller
{
    /** Meta's one-time check when the webhook is set up in the Meta app. */
    public function verify(Request $request, WhatsApp $whatsapp): Response
    {
        $token = $whatsapp->verifyToken();
        abort_unless($request->query('hub_mode') === 'subscribe' && filled($token) && hash_equals((string) $token, (string) $request->query('hub_verify_token')), 403);

        return response((string) $request->query('hub_challenge'), 200, ['Content-Type' => 'text/plain']);
    }

    public function receive(Request $request, WhatsApp $whatsapp): Response
    {
        abort_unless($whatsapp->signatureValid($request->getContent(), $request->header('X-Hub-Signature-256')), 403);
        if ($whatsapp->enabled()) {
            $whatsapp->receive((array) $request->json()->all());
        }

        return response('', 200);
    }
}
