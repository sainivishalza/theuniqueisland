<?php

namespace App\Support;

use App\Models\Island;
use App\Settings\IntegrationSettings;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/** Calls to the outside services set up in Admin, System, More connections. Each method returns null when it worked, or a short reason. */
class Integrations
{
    public function __construct(private IntegrationSettings $settings) {}

    public function testBackup(): ?string
    {
        if (! $this->settings->backup_bucket || ! $this->settings->backup_key || ! $this->settings->backup_secret) {
            return 'Fill in the bucket, key and secret first.';
        }
        IntegrationSettings::applyToConfig();
        if (! $this->settings->offsite_backup) {
            config(['filesystems.disks.offsite' => ['driver' => 's3', 'key' => $this->settings->backup_key, 'secret' => $this->settings->backup_secret, 'region' => $this->settings->backup_region ?: 'auto',
                'bucket' => $this->settings->backup_bucket, 'endpoint' => $this->settings->backup_endpoint ?: null, 'use_path_style_endpoint' => (bool) $this->settings->backup_endpoint, 'throw' => true]]);
        }
        try {
            $disk = Storage::build(config('filesystems.disks.offsite'));
            $disk->put('connection-test.txt', 'ok');
            $disk->delete('connection-test.txt');

            return null;
        } catch (\Throwable $e) {
            return 'The bucket did not accept a test file: '.mb_substr($e->getMessage(), 0, 200);
        }
    }

    public function testTelegram(): ?string
    {
        if (! $this->settings->telegram_token || ! $this->settings->telegram_chat) {
            return 'Fill in the bot token and the channel first.';
        }
        $response = Http::timeout(10)->get('https://api.telegram.org/bot'.$this->settings->telegram_token.'/getChat', ['chat_id' => $this->settings->telegram_chat]);

        return $response->successful() && $response->json('ok') ? null : 'Telegram said: '.($response->json('description') ?? 'no answer');
    }

    public function testPinterest(): ?string
    {
        if (! $this->settings->pinterest_token) {
            return 'Fill in the access token first.';
        }
        $response = Http::timeout(10)->withToken($this->settings->pinterest_token)->get('https://api.pinterest.com/v5/user_account');

        return $response->successful() ? null : 'Pinterest said: '.($response->json('message') ?? $response->status());
    }

    public function testLinkedIn(): ?string
    {
        if (! $this->settings->linkedin_token) {
            return 'Fill in the access token first.';
        }
        $response = Http::timeout(10)->withToken($this->settings->linkedin_token)->get('https://api.linkedin.com/v2/userinfo');

        return $response->successful() ? null : 'LinkedIn said: '.($response->json('message') ?? $response->status());
    }

    /** Posts one new island to the Telegram channel. Only called for islands that just went live, when the switch is on. */
    public function announceOnTelegram(Island $island): ?string
    {
        if (! $this->settings->telegram_alerts || ! $this->settings->telegram_token || ! $this->settings->telegram_chat) {
            return 'Telegram alerts are off.';
        }
        $text = '🏝 '.$island->getTranslation('title', 'en').($island->country ? ', '.$island->country->name : '')
            .($island->sale_price ? "\n".Currency::format((float) $island->sale_price, $island->sale_currency) : '')."\n".route('islands.show', $island->slug);
        $response = Http::timeout(10)->post('https://api.telegram.org/bot'.$this->settings->telegram_token.'/sendMessage', ['chat_id' => $this->settings->telegram_chat, 'text' => $text]);

        return $response->successful() ? null : 'Telegram said: '.($response->json('description') ?? 'no answer');
    }

    /**
     * A private message to the owner, with buttons that open admin pages.
     *
     * @param  array<string, string>  $buttons  label => address
     */
    public function tellOwner(string $text, array $buttons): ?string
    {
        if (! $this->settings->morning_telegram || ! $this->settings->telegram_token || ! $this->settings->telegram_owner_chat) {
            return 'The Telegram morning message is off.';
        }
        $response = Http::timeout(10)->post('https://api.telegram.org/bot'.$this->settings->telegram_token.'/sendMessage', [
            'chat_id' => $this->settings->telegram_owner_chat, 'text' => mb_substr($text, 0, 4000),
            'reply_markup' => ['inline_keyboard' => collect($buttons)->map(fn (string $url, string $label) => [['text' => $label, 'url' => $url]])->values()->all()],
        ]);

        return $response->successful() ? null : 'Telegram said: '.($response->json('description') ?? 'no answer');
    }

    /** Publishes an approved social post on Pinterest as a pin with the island's photo and link. */
    public function pin(Island $island, string $text): ?string
    {
        $image = $island->getFirstMediaUrl('photos', 'hero');
        if (! $this->settings->pinterest_posts || ! $this->settings->pinterest_token || ! $this->settings->pinterest_board || ! $image) {
            return 'Pinterest is off, or the board or a photo is missing.';
        }
        $response = Http::timeout(20)->withToken($this->settings->pinterest_token)->post('https://api.pinterest.com/v5/pins', [
            'board_id' => $this->settings->pinterest_board, 'title' => mb_substr((string) $island->getTranslation('title', 'en'), 0, 100), 'description' => mb_substr($text, 0, 500),
            'link' => route('islands.show', $island->slug), 'media_source' => ['source_type' => 'image_url', 'url' => $image],
        ]);

        return $response->successful() ? null : 'Pinterest said: '.($response->json('message') ?? $response->status());
    }

    /** Publishes an approved social post on LinkedIn (a company page or a person, as set in admin) with the island's link. */
    public function linkedIn(Island $island, string $text): ?string
    {
        if (! $this->settings->linkedin_posts || ! $this->settings->linkedin_token || ! $this->settings->linkedin_author) {
            return 'LinkedIn is off, or the page is missing.';
        }
        $response = Http::timeout(20)->withToken($this->settings->linkedin_token)->withHeaders(['X-Restli-Protocol-Version' => '2.0.0'])->post('https://api.linkedin.com/v2/ugcPosts', [
            'author' => $this->settings->linkedin_author, 'lifecycleState' => 'PUBLISHED', 'visibility' => ['com.linkedin.ugc.MemberNetworkVisibility' => 'PUBLIC'],
            'specificContent' => ['com.linkedin.ugc.ShareContent' => ['shareCommentary' => ['text' => mb_substr($text, 0, 2900)], 'shareMediaCategory' => 'ARTICLE',
                'media' => [['status' => 'READY', 'originalUrl' => route('islands.show', $island->slug)]]]],
        ]);

        return $response->successful() ? null : 'LinkedIn said: '.($response->json('message') ?? $response->status());
    }
}
