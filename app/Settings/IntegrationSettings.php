<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Keys for outside services used by the batch-of-50 features, entered by the owner in Admin, System, More connections.
 * Every secret is stored encrypted and never sent back to the browser. Each service stays off until its switch is on.
 */
class IntegrationSettings extends Settings
{
    public bool $offsite_backup;

    public ?string $backup_endpoint;

    public ?string $backup_region;

    public ?string $backup_bucket;

    public ?string $backup_key;

    public ?string $backup_secret;

    public bool $telegram_alerts;

    public ?string $telegram_token;

    public ?string $telegram_chat;

    public bool $pinterest_posts;

    public ?string $pinterest_token;

    public ?string $pinterest_board;

    public bool $linkedin_posts;

    public ?string $linkedin_token;

    public ?string $linkedin_author;

    public bool $whatsapp_broadcast;

    public ?string $whatsapp_template;

    public ?string $clarity_id;

    public bool $push_alerts;

    public bool $indexnow;

    public bool $morning_telegram;

    public ?string $telegram_owner_chat;

    public ?string $push_public_key;

    public ?string $push_private_key;

    public static function group(): string
    {
        return 'integrations';
    }

    public static function encrypted(): array
    {
        return ['backup_key', 'backup_secret', 'telegram_token', 'pinterest_token', 'linkedin_token', 'push_private_key'];
    }

    /** @return array<int, string> */
    public static function secrets(): array
    {
        return self::encrypted();
    }

    /** Points the off-server backup copy at the bucket saved in admin, when it is switched on and complete. Server .env settings still work when it is not. */
    public static function applyToConfig(): void
    {
        try {
            $s = app(self::class);
            if (! $s->offsite_backup || ! $s->backup_bucket || ! $s->backup_key || ! $s->backup_secret) {
                return;
            }
            config([
                'filesystems.disks.offsite' => ['driver' => 's3', 'key' => $s->backup_key, 'secret' => $s->backup_secret, 'region' => $s->backup_region ?: 'auto',
                    'bucket' => $s->backup_bucket, 'endpoint' => $s->backup_endpoint ?: null, 'use_path_style_endpoint' => (bool) $s->backup_endpoint, 'throw' => true],
                'backup.backup.destination.disks' => ['local', 'offsite'],
                'backup.monitor_backups.0.disks' => ['local', 'offsite'],
            ]);
        } catch (\Throwable) {
            // No settings saved yet.
        }
    }
}
