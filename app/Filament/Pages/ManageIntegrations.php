<?php

namespace App\Filament\Pages;

use App\Models\PushSubscription;
use App\Settings\IntegrationSettings;
use App\Support\BrowserPush;
use App\Support\Integrations;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Keys for the off-server backup, Telegram island alerts, Pinterest and LinkedIn posts, WhatsApp broadcasts and Microsoft Clarity.
 * Secrets are never sent back to the browser: a field left empty keeps what was saved. Every service starts switched off.
 */
class ManageIntegrations extends SettingsPage
{
    protected static string $settings = IntegrationSettings::class;

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPuzzlePiece;

    protected static ?string $navigationLabel = 'More connections';

    protected static ?string $title = 'More connections';

    /** @var array<string, bool> */
    public array $saved = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false;
    }

    protected function getHeaderActions(): array
    {
        $test = fn (string $label, string $method) => Action::make($method)->label($label)->color('gray')->action(function () use ($method) {
            $problem = app(Integrations::class)->{$method}();
            $problem ? Notification::make()->title('Not working yet')->body($problem)->danger()->send() : Notification::make()->title('Connected')->success()->send();
        });

        $keys = Action::make('pushKeys')->label('Make browser notification keys')->color('gray')
            ->requiresConfirmation()->modalDescription('New keys stop notifications to browsers that signed up with the old ones. Make them once, before you switch notifications on.')
            ->action(function () {
                $made = BrowserPush::makeKeys();
                $settings = app(IntegrationSettings::class);
                $settings->push_public_key = $made['publicKey'];
                $settings->push_private_key = $made['privateKey'];
                $settings->save();
                PushSubscription::query()->delete();
                $this->saved['push_private_key'] = true;
                Notification::make()->title('Keys made')->success()->send();
            });

        return [$keys, $test('Test backup bucket', 'testBackup'), $test('Test Telegram', 'testTelegram'), $test('Test Pinterest', 'testPinterest'), $test('Test LinkedIn', 'testLinkedIn')];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        foreach (IntegrationSettings::secrets() as $key) {
            $this->saved[$key] = filled($data[$key] ?? null);
            $data[$key] = null;
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $current = app(IntegrationSettings::class);
        foreach (IntegrationSettings::secrets() as $key) {
            $data[$key] = filled($data[$key] ?? null) ? trim((string) $data[$key]) : $current->{$key};
        }

        return $data;
    }

    public function form(Schema $schema): Schema
    {
        $hint = fn (string $key) => ($this->saved[$key] ?? false) ? 'Saved. Leave empty to keep it.' : 'Not saved yet.';
        $secret = fn (string $key, string $label) => TextInput::make($key)->label($label)->password()->revealable(false)->maxLength(2000)->helperText(fn () => $hint($key));

        return $schema->components([
            Section::make('Off-server backup copy')->description('Any storage that speaks the S3 protocol: Cloudflare R2, Backblaze B2, Amazon S3 or similar. Each night the backup is also copied there, so a server failure loses nothing.')->schema([
                Toggle::make('offsite_backup')->label('Copy the nightly backup to this bucket')->columnSpanFull(),
                TextInput::make('backup_endpoint')->label('Endpoint (leave empty for Amazon S3)')->url()->maxLength(255),
                TextInput::make('backup_region')->label('Region')->maxLength(40),
                TextInput::make('backup_bucket')->label('Bucket name')->maxLength(120),
                $secret('backup_key', 'Access key'),
                $secret('backup_secret', 'Secret key'),
            ])->columns(2),
            Section::make('Telegram island alerts')->description('Make a public Telegram channel, add your bot to it as an admin, and enter the bot token from @BotFather and the channel (for example @theuniqueisland). Each new island is posted there; visitors who join the channel get them.')->schema([
                Toggle::make('telegram_alerts')->label('Post each new island to the Telegram channel')->columnSpanFull(),
                $secret('telegram_token', 'Bot token'),
                Toggle::make('morning_telegram')->label('Send me the morning message on Telegram too')->columnSpanFull(),
                TextInput::make('telegram_owner_chat')->label('My own Telegram chat ID')->maxLength(40)->helperText('Write to your bot once, then ask @userinfobot for your number. Not the public channel.'),
                TextInput::make('telegram_chat')->label('Channel')->maxLength(100),
            ])->columns(2),
            Section::make('Pinterest and LinkedIn')->description('Posts are drafted under Social posts like Facebook and Instagram, and go out only after you approve each one.')->schema([
                Toggle::make('pinterest_posts')->label('Pinterest on'),
                Toggle::make('linkedin_posts')->label('LinkedIn on'),
                $secret('pinterest_token', 'Pinterest access token'),
                TextInput::make('pinterest_board')->label('Pinterest board ID')->maxLength(60),
                $secret('linkedin_token', 'LinkedIn access token'),
                TextInput::make('linkedin_author')->label('LinkedIn page (urn:li:organization:123 or urn:li:person:abc)')->maxLength(120),
            ])->columns(2),
            Section::make('WhatsApp island broadcast')->description('Uses your WhatsApp Business connection. Only people who ask for island alerts on WhatsApp receive them, through a message template approved by Meta, once a week, with a way to stop.')->schema([
                Toggle::make('whatsapp_broadcast')->label('Send the weekly new-islands message to people who asked for it'),
                TextInput::make('whatsapp_template')->label('Approved template name')->maxLength(100)->helperText('A template with one text variable for the list of new islands.'),
            ])->columns(2),
            Section::make('Browser notifications for new islands')->description(fn () => 'Visitors who press "Tell me about new islands" in the site footer get a notice in their browser when an island goes live. First press "Make browser notification keys" above. Browsers signed up: '.PushSubscription::count().'.')->schema([
                Toggle::make('indexnow')->label('Tell Bing and Yandex about each new island (IndexNow)')->columnSpanFull(),
                Toggle::make('push_alerts')->label('Send a browser notice for each new island')
                    ->helperText(fn () => filled(app(IntegrationSettings::class)->push_public_key) ? 'Keys are made.' : 'Make the keys first.'),
            ]),
            Section::make('Visitor heatmaps')->schema([
                TextInput::make('clarity_id')->label('Microsoft Clarity project ID')->maxLength(40)->regex('/^[a-z0-9]+$/i')
                    ->helperText('Loaded only for visitors who accepted analytics cookies. Clarity is free and shows where visitors click and scroll.'),
            ]),
        ]);
    }
}
