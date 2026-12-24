<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * The Facebook Page and Instagram business account, connected by the owner with "Connect with Facebook" in Admin, System,
 * Facebook and Instagram. Only tokens are kept (encrypted), never a Meta password.
 */
class MetaSettings extends Settings
{
    public bool $enabled;

    public ?string $app_id;

    public ?string $app_secret;

    public ?string $verify_token;

    public string $graph_version;

    public ?string $user_token;

    public ?string $user_token_expires_at;

    public ?string $page_id;

    public ?string $page_name;

    public ?string $page_token;

    public ?string $ig_user_id;

    public ?string $ig_username;

    public static function group(): string
    {
        return 'meta';
    }

    public static function encrypted(): array
    {
        return ['app_secret', 'verify_token', 'user_token', 'page_token'];
    }

    public function pageConnected(): bool
    {
        return $this->enabled && filled($this->page_id) && filled($this->page_token);
    }

    public function instagramConnected(): bool
    {
        return $this->pageConnected() && filled($this->ig_user_id);
    }
}
