<?php

namespace App\Filament\Pages;

use App\Settings\VerificationSettings;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/** How sellers are checked: whether the badge needs a partner lawyer, and the online ID check provider. Keys are never shown again. */
class ManageVerification extends SettingsPage
{
    protected static string $settings = VerificationSettings::class;

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?string $navigationLabel = 'Ownership verification';

    protected static ?string $title = 'Ownership verification';

    private const SECRETS = ['sumsub_app_token', 'sumsub_secret', 'onfido_api_token', 'webhook_secret'];

    /** @var array<string, bool> */
    public array $saved = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false;
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        foreach (self::SECRETS as $key) {
            $this->saved[$key] = filled($data[$key] ?? null);
            $data[$key] = null;
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $current = app(VerificationSettings::class);
        foreach (self::SECRETS as $key) {
            $data[$key] = filled($data[$key] ?? null) ? trim((string) $data[$key]) : $current->{$key};
        }

        return $data;
    }

    public function form(Schema $schema): Schema
    {
        $hint = fn (string $key) => ($this->saved[$key] ?? false) ? 'Saved. Leave empty to keep it.' : 'Not saved yet.';
        $secret = fn (string $key, string $label) => TextInput::make($key)->label($label)->password()->revealable(false)->maxLength(300)->helperText(fn () => $hint($key));

        return $schema->components([
            Section::make('Verified badge')->schema([
                Toggle::make('needs_lawyer')->label('The badge needs a partner lawyer\'s confirmation')
                    ->helperText('On: a listing shows "Verified" only after you record that an approved partner lawyer confirmed the seller owns it (Islands, Ownership).'),
            ]),
            Section::make('Online ID check of sellers')->description('The seller shows their ID on the provider\'s own page. The site keeps only the result, never the ID. Each check is paid to the provider. Webhook address: '.url('/webhooks/id-check/{sumsub or onfido}'))->schema([
                Toggle::make('id_enabled')->label('ID checks on')->live(),
                Select::make('id_provider')->label('Provider')->options(['sumsub' => 'Sumsub', 'onfido' => 'Onfido'])->required()->live(),
                $secret('sumsub_app_token', 'Sumsub app token')->visible(fn (Get $get) => $get('id_provider') === 'sumsub'),
                $secret('sumsub_secret', 'Sumsub secret key')->visible(fn (Get $get) => $get('id_provider') === 'sumsub'),
                TextInput::make('sumsub_level')->label('Sumsub level name')->required()->maxLength(80)->visible(fn (Get $get) => $get('id_provider') === 'sumsub'),
                $secret('onfido_api_token', 'Onfido API token')->visible(fn (Get $get) => $get('id_provider') === 'onfido'),
                TextInput::make('onfido_workflow_id')->label('Onfido workflow ID')->maxLength(80)->visible(fn (Get $get) => $get('id_provider') === 'onfido'),
                Select::make('onfido_region')->label('Onfido region')->options(['eu' => 'EU', 'us' => 'US', 'ca' => 'Canada'])->required()->visible(fn (Get $get) => $get('id_provider') === 'onfido'),
                $secret('webhook_secret', 'Webhook secret (from the provider)'),
            ])->columns(2),
        ]);
    }
}
