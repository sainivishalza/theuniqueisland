<?php

namespace App\Filament\Pages;

use App\Settings\WhatsAppSettings;
use App\Support\Channels\WhatsApp;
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
 * Connects WhatsApp Business (Meta Cloud API). The token and secrets are never sent back to the browser: a field left empty keeps
 * the saved value. Messages arrive in Admin, Inbox, WhatsApp; every reply waits for a person to send it.
 */
class ManageWhatsApp extends SettingsPage
{
    protected static string $settings = WhatsAppSettings::class;

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftEllipsis;

    protected static ?string $navigationLabel = 'WhatsApp';

    protected static ?string $title = 'WhatsApp Business';

    private const SECRETS = ['access_token', 'verify_token', 'app_secret'];

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('test')->label('Test the connection')->icon('heroicon-o-signal')
                ->action(function () {
                    $problem = app(WhatsApp::class)->test();
                    $problem
                        ? Notification::make()->title('Not working yet')->body($problem)->danger()->send()
                        : Notification::make()->title('Connected')->body((string) app(WhatsApp::class)->label())->success()->send();
                }),
        ];
    }

    /** Secrets are never put back into the form. */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        foreach (self::SECRETS as $key) {
            $this->saved[$key] = filled($data[$key] ?? null);
            $data[$key] = null;
        }

        return $data;
    }

    /** An empty secret field keeps what was saved. */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $current = app(WhatsAppSettings::class);
        foreach (self::SECRETS as $key) {
            $data[$key] = filled($data[$key] ?? null) ? trim((string) $data[$key]) : $current->{$key};
        }

        return $data;
    }

    /** @var array<string, bool> */
    public array $saved = [];

    public function form(Schema $schema): Schema
    {
        $hint = fn (string $key) => ($this->saved[$key] ?? false) ? 'Saved. Leave empty to keep it.' : 'Not saved yet.';

        return $schema->components([
            Section::make('Connection')->description('From your Meta app: WhatsApp, API Setup. Use a permanent System User token, not the 24-hour test token.')->schema([
                Toggle::make('enabled')->label('WhatsApp on')->helperText('Off: nothing is received or sent. On: new messages appear in Inbox, WhatsApp, and the agent drafts replies for you to send.'),
                TextInput::make('phone_number_id')->label('Phone number ID')->maxLength(40)->regex('/^\d+$/'),
                TextInput::make('business_account_id')->label('WhatsApp Business account ID')->maxLength(40)->regex('/^\d+$/'),
                TextInput::make('access_token')->label('Access token')->password()->revealable(false)->maxLength(1000)->helperText(fn () => $hint('access_token')),
                TextInput::make('graph_version')->label('Graph API version')->required()->regex('/^v\d+\.\d+$/')->maxLength(10),
            ])->columns(2),
            Section::make('Webhook')->description('In your Meta app, WhatsApp, Configuration: callback URL '.route('webhooks.whatsapp').' with the verify token below, then subscribe to "messages".')->schema([
                TextInput::make('verify_token')->label('Verify token (any long random text)')->password()->revealable(false)->minLength(16)->maxLength(200)->helperText(fn () => $hint('verify_token')),
                TextInput::make('app_secret')->label('App secret (App settings, Basic)')->password()->revealable(false)->maxLength(200)->helperText(fn () => $hint('app_secret')),
            ])->columns(2),
        ]);
    }
}
