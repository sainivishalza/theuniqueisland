<?php

namespace App\Support\Channels;

use App\Models\ChannelMessage;
use App\Models\Conversation;
use App\Models\WhatsappSubscriber;
use App\Settings\WhatsAppSettings;
use App\Support\ChannelNotConnected;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * WhatsApp Business through Meta's Cloud API: messages arrive by webhook into Admin, Inbox, WhatsApp, and replies go out only
 * when a person presses send there. WhatsApp allows a free reply only within 24 hours of the person's last message.
 */
class WhatsApp
{
    public const WINDOW_HOURS = 24;

    public function __construct(private WhatsAppSettings $settings) {}

    public function connected(): bool
    {
        return $this->settings->connected();
    }

    public function enabled(): bool
    {
        return $this->settings->enabled;
    }

    /** Checks the number ID and token with Meta. Null when they work, else a reason for the owner. */
    public function test(): ?string
    {
        if (blank($this->settings->phone_number_id) || blank($this->settings->access_token)) {
            return 'Enter the phone number ID and the access token first.';
        }
        try {
            $response = $this->http()->get($this->url($this->settings->phone_number_id), ['fields' => 'display_phone_number,verified_name']);
        } catch (\Throwable) {
            return 'Meta could not be reached.';
        }

        return $response->successful() ? null : 'Meta answered: '.Str::limit((string) ($response->json('error.message') ?? 'HTTP '.$response->status()), 200);
    }

    /** The number's name and phone as Meta shows them, after a successful test. */
    public function label(): ?string
    {
        $response = rescue(fn () => $this->http()->get($this->url((string) $this->settings->phone_number_id), ['fields' => 'display_phone_number,verified_name']), null, false);

        return $response?->successful() ? trim($response->json('verified_name').' '.$response->json('display_phone_number')) : null;
    }

    /** Sends a text reply in a WhatsApp conversation, inside WhatsApp's 24-hour window. */
    public function send(Conversation $conversation, string $body): ChannelMessage
    {
        if ($conversation->channel !== 'whatsapp') {
            throw new RuntimeException('Not a WhatsApp conversation.');
        }
        if (! $this->connected()) {
            throw new ChannelNotConnected('WhatsApp');
        }
        $lastIn = $conversation->channelMessages()->where('direction', 'in')->reorder()->latest('sent_at')->value('sent_at');
        if (! $lastIn || Carbon::parse($lastIn)->lt(now()->subHours(self::WINDOW_HOURS))) {
            throw new ChannelRefused('WhatsApp allows a free reply only within 24 hours of their last message. Reply by email or wait for them to write again.');
        }
        $response = $this->http()->post($this->url($this->settings->phone_number_id.'/messages'), [
            'messaging_product' => 'whatsapp', 'recipient_type' => 'individual', 'to' => $conversation->contact_key, 'type' => 'text',
            'text' => ['preview_url' => false, 'body' => Str::limit($body, 4000, '')],
        ]);
        if (! $response->successful()) {
            throw new ChannelRefused('WhatsApp did not send it: '.Str::limit((string) ($response->json('error.message') ?? 'HTTP '.$response->status()), 200));
        }
        $message = ChannelMessage::create(['conversation_id' => $conversation->id, 'direction' => 'out', 'body' => $body,
            'external_id' => $response->json('messages.0.id'), 'sent_at' => now()]);
        Conversation::record('whatsapp', $conversation->contact_key, null, 'You: '.$body, now(), false);

        return $message;
    }

    /** Sends an approved message template with one text value to a number that asked for it. Returns null when it went, or the reason. */
    public function sendTemplate(string $phone, string $template, string $language, string $text): ?string
    {
        if (! $this->connected()) {
            return 'WhatsApp is not connected.';
        }
        $response = $this->http()->post($this->url($this->settings->phone_number_id.'/messages'), [
            'messaging_product' => 'whatsapp', 'to' => preg_replace('/\D/', '', $phone), 'type' => 'template',
            'template' => ['name' => $template, 'language' => ['code' => $language], 'components' => [['type' => 'body', 'parameters' => [['type' => 'text', 'text' => Str::limit($text, 1000, '')]]]]],
        ]);

        return $response->successful() ? null : Str::limit((string) ($response->json('error.message') ?? 'HTTP '.$response->status()), 200);
    }

    /** True when the webhook call really comes from Meta: its signature matches the app secret. */
    public function signatureValid(string $rawBody, ?string $signature): bool
    {
        $secret = (string) $this->settings->app_secret;

        return $secret !== '' && is_string($signature) && hash_equals('sha256='.hash_hmac('sha256', $rawBody, $secret), $signature);
    }

    public function verifyToken(): ?string
    {
        return $this->settings->verify_token;
    }

    /**
     * Files every incoming text message of a webhook call; anything else (statuses, media) is noted as such. Returns how many were filed.
     *
     * @param  array<string, mixed>  $payload
     */
    public function receive(array $payload): int
    {
        $filed = 0;
        foreach ((array) ($payload['entry'] ?? []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                $value = (array) ($change['value'] ?? []);
                if (($change['field'] ?? '') !== 'messages' || ($value['metadata']['phone_number_id'] ?? null) !== $this->settings->phone_number_id) {
                    continue;
                }
                $names = collect((array) ($value['contacts'] ?? []))->mapWithKeys(fn ($c) => [(string) ($c['wa_id'] ?? '') => (string) ($c['profile']['name'] ?? '')]);
                foreach ((array) ($value['messages'] ?? []) as $message) {
                    $from = preg_replace('/\D/', '', (string) ($message['from'] ?? ''));
                    $id = (string) ($message['id'] ?? '');
                    if ($from === '' || $id === '' || ChannelMessage::where('external_id', $id)->exists()) {
                        continue;
                    }
                    $text = ($message['type'] ?? '') === 'text' ? (string) ($message['text']['body'] ?? '') : '['.Str::limit((string) ($message['type'] ?? 'message'), 20, '').' received: open WhatsApp to see it]';
                    // STOP ends the weekly island alerts on WhatsApp; START turns them back on for someone who signed up on the site.
                    if (in_array($command = strtoupper(trim($text)), ['STOP', 'START'], true)) {
                        WhatsappSubscriber::where('phone', $from)->update($command === 'STOP' ? ['unsubscribed_at' => now()] : ['unsubscribed_at' => null, 'confirmed_at' => now()]);
                    }
                    $at = isset($message['timestamp']) ? Carbon::createFromTimestamp((int) $message['timestamp']) : now();
                    $conversation = Conversation::record('whatsapp', $from, $names[$from] ?? null, $text, $at, true);
                    ChannelMessage::create(['conversation_id' => $conversation->id, 'direction' => 'in', 'body' => Str::limit($text, 4000, ''), 'external_id' => $id, 'sent_at' => $at]);
                    $filed++;
                }
            }
        }

        return $filed;
    }

    private function url(string $path): string
    {
        return 'https://graph.facebook.com/'.($this->settings->graph_version ?: 'v23.0').'/'.ltrim($path, '/');
    }

    private function http(): PendingRequest
    {
        return Http::withToken((string) $this->settings->access_token)->acceptJson()->timeout(20);
    }
}
