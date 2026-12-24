<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** Ownership verification, set in Admin, System, Ownership verification. Keys are stored encrypted and never shown again. */
class VerificationSettings extends Settings
{
    public bool $needs_lawyer;

    public bool $id_enabled;

    public string $id_provider;

    public ?string $sumsub_app_token;

    public ?string $sumsub_secret;

    public string $sumsub_level;

    public ?string $onfido_api_token;

    public ?string $onfido_workflow_id;

    public string $onfido_region;

    public ?string $webhook_secret;

    public static function group(): string
    {
        return 'verification';
    }

    public static function encrypted(): array
    {
        return ['sumsub_app_token', 'sumsub_secret', 'onfido_api_token', 'webhook_secret'];
    }

    public function idReady(): bool
    {
        return $this->id_enabled && ($this->id_provider === 'onfido'
            ? filled($this->onfido_api_token) && filled($this->onfido_workflow_id)
            : filled($this->sumsub_app_token) && filled($this->sumsub_secret));
    }
}
