<?php

namespace App\Support;

use App\Models\Island;
use App\Models\PushSubscription;
use App\Settings\IntegrationSettings;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\VAPID;
use Minishlink\WebPush\WebPush;

/** Browser notifications for new islands: the keys made in admin, and the sending. A browser that is gone (404 or 410) is removed. */
class BrowserPush
{
    public function __construct(private IntegrationSettings $settings) {}

    public function ready(): bool
    {
        return $this->settings->push_alerts && filled($this->settings->push_public_key) && filled($this->settings->push_private_key);
    }

    /** @return array{publicKey: string, privateKey: string} */
    public static function makeKeys(): array
    {
        return VAPID::createVapidKeys();
    }

    /** @return int how many browsers it went to */
    public function announce(Island $island): int
    {
        if (! $this->ready()) {
            return 0;
        }
        $payload = json_encode([
            'title' => 'New island: '.$island->getTranslation('title', 'en'),
            'body' => trim(implode(' · ', array_filter([$island->country?->name, $island->area_ha ? rtrim(rtrim(number_format((float) $island->area_ha, 1), '0'), '.').' ha' : null]))),
            'url' => route('islands.show', $island->slug),
            'icon' => $island->getFirstMediaUrl('photos', 'thumb') ?: null,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $this->send((string) $payload);
    }

    public function send(string $payload): int
    {
        $push = $this->client();
        $sent = 0;
        PushSubscription::query()->chunkById(200, function ($subscriptions) use ($push, $payload, &$sent) {
            foreach ($subscriptions as $sub) {
                $push->queueNotification(Subscription::create(['endpoint' => $sub->endpoint, 'publicKey' => $sub->public_key, 'authToken' => $sub->auth_token]), $payload);
            }
            foreach ($push->flush() as $report) {
                $endpoint = $report->getEndpoint();
                if ($report->isSuccess()) {
                    $sent++;
                    PushSubscription::where('endpoint', $endpoint)->update(['last_sent_at' => now()]);
                } elseif ($report->isSubscriptionExpired()) {
                    PushSubscription::where('endpoint', $endpoint)->delete();
                }
            }
        });

        return $sent;
    }

    protected function client(): WebPush
    {
        return new WebPush(['VAPID' => ['subject' => config('app.url'), 'publicKey' => $this->settings->push_public_key, 'privateKey' => $this->settings->push_private_key]], ['TTL' => 86400]);
    }
}
