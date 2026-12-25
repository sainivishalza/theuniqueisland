<?php

namespace App\Console\Commands;

use App\Models\Island;
use App\Models\WhatsappSubscriber;
use App\Settings\IntegrationSettings;
use App\Support\Channels\WhatsApp;
use Illuminate\Console\Command;

/** Once a week, sends the week's new islands to people who asked for them on WhatsApp, through the approved template. Only when switched on. */
class BroadcastWhatsApp extends Command
{
    protected $signature = 'whatsapp:broadcast';

    protected $description = "Send the week's new islands to WhatsApp subscribers";

    public function handle(IntegrationSettings $settings, WhatsApp $whatsapp): int
    {
        if (! $settings->whatsapp_broadcast || ! $settings->whatsapp_template || ! $whatsapp->connected()) {
            return self::SUCCESS;
        }
        $new = Island::live()->where('is_private', false)->where('is_demo', false)->where('published_at', '>=', now()->subWeek())->with('country')->latest('published_at')->limit(5)->get();
        if ($new->isEmpty()) {
            return self::SUCCESS;
        }
        $text = $new->map(fn (Island $i) => $i->getTranslation('title', 'en').($i->country ? ' ('.$i->country->name.')' : '').' '.route('islands.show', $i->slug))->implode(' · ');
        $sent = 0;
        foreach (WhatsappSubscriber::whereNotNull('confirmed_at')->whereNull('unsubscribed_at')->limit(1000)->get() as $subscriber) {
            if (! $whatsapp->sendTemplate($subscriber->phone, $settings->whatsapp_template, $subscriber->locale === 'en' ? 'en' : $subscriber->locale, $text)) {
                $sent++;
            }
        }
        $this->info($sent.' message(s) sent.');

        return self::SUCCESS;
    }
}
