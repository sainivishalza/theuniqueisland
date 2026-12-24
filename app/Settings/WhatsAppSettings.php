<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * The WhatsApp Business (Cloud API) connection, entered by the owner in Admin, System, WhatsApp.
 * The token and secrets are stored encrypted and never shown again after saving.
 */
class WhatsAppSettings extends Settings
{
    public bool $enabled;

    public ?string $phone_number_id;

    public ?string $business_account_id;

    public ?string $access_token;

    public ?string $verify_token;

    public ?string $app_secret;

    public string $graph_version;

    public static function group(): string
    {
        return 'whatsapp';
    }

    public static function encrypted(): array
    {
        return ['access_token', 'verify_token', 'app_secret'];
    }

    /** Switched on and filled in enough to send. */
    public function connected(): bool
    {
        return $this->enabled && filled($this->phone_number_id) && filled($this->access_token);
    }
}
