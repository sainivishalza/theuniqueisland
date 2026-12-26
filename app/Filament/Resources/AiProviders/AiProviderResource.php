<?php

namespace App\Filament\Resources\AiProviders;

use App\Filament\Resources\AiProviders\Pages\ManageAiProviders;
use App\Models\AiProvider;
use App\Support\Agent\OpenAiCompatibleBrain;
use App\Support\Agent\ProviderPresets;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** AI services for the agent, tried from the top down. Keys are stored encrypted and never shown again in full. */
class AiProviderResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static ?string $model = AiProvider::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCpuChip;

    protected static ?string $navigationLabel = 'AI providers';

    protected static ?string $modelLabel = 'AI provider';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('service')->label('Company')->options(array_map(fn (array $p) => $p['name'], ProviderPresets::ALL) + ['other' => 'Other (type it yourself)'])
                ->default('other')->selectablePlaceholder(false)->live()->dehydrated(false)
                ->afterStateHydrated(fn (Select $component, ?AiProvider $record) => $component->state(ProviderPresets::keyFor($record?->base_url)))
                ->afterStateUpdated(function (?string $state, Set $set) {
                    $preset = ProviderPresets::ALL[$state] ?? null;
                    $set('name', $preset['name'] ?? null);
                    $set('base_url', $preset['base_url'] ?? null);
                    $set('model', $preset['models'][0] ?? null);
                    $set('account_id', null);
                })
                ->helperText(fn (Get $get) => isset(ProviderPresets::ALL[$get('service')])
                    ? ProviderPresets::ALL[$get('service')]['note'].' Key: '.ProviderPresets::ALL[$get('service')]['keys']
                    : 'Type the name, address and model below.'),
            TextInput::make('account_id')->label('Cloudflare Account ID')->dehydrated(false)->live(onBlur: true)->maxLength(64)
                ->visible(fn (Get $get) => $get('service') === 'cloudflare')
                ->afterStateHydrated(fn (TextInput $component, ?AiProvider $record) => $component->state(preg_match('~/accounts/([A-Za-z0-9]+)/~', (string) $record?->base_url, $m) ? $m[1] : null))
                ->afterStateUpdated(fn (?string $state, Set $set) => $set('base_url', str_replace('{ACCOUNT_ID}', preg_replace('/[^A-Za-z0-9]/', '', (string) $state) ?: '{ACCOUNT_ID}', ProviderPresets::ALL['cloudflare']['base_url'])))
                ->helperText('On the Workers AI page of your Cloudflare dashboard.'),
            TextInput::make('name')->required()->maxLength(60)->placeholder('OpenRouter'),
            TextInput::make('base_url')->label('Base URL')->required()->maxLength(255)->rule('starts_with:https://')->rule('not_regex:/[{}]/')
                ->validationMessages(['not_regex' => 'Type your Cloudflare Account ID above, or finish the address.'])
                ->placeholder('https://openrouter.ai/api/v1')->helperText('Filled in when you pick a company; you can change it. It is the address just before /chat/completions.'),
            TextInput::make('model')->required()->maxLength(120)->placeholder('openrouter/free')
                ->datalist(fn (Get $get) => ProviderPresets::ALL[$get('service')]['models'] ?? [])->helperText('Pick a suggestion or type any model name.'),
            TextInput::make('api_key')->label('API key')->password()->revealable(false)->autocomplete('new-password')->maxLength(500)
                ->required(fn (string $operation) => $operation === 'create')
                ->formatStateUsing(fn () => null)->dehydrated(fn ($state) => filled($state))
                ->helperText(fn (?AiProvider $record) => filled($record?->api_key) ? 'Saved key ends in '.$record->maskedKey().'. Leave empty to keep it.'
                    : 'Stored encrypted. You will not see it again.'.(($page = $record?->keyPage()) ? ' Get a key at '.$page : '')),
            Toggle::make('is_active')->label('In use')->default(true),
            Toggle::make('chat_only')->label('Keep for the chat box')->helperText('Written drafts do not use it, so they cannot use up the chat\'s allowance.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort')->reorderable('sort')
            ->description('The agent asks the top provider first and moves down the list when one fails or is over its limit. A row without a key is skipped. Drag to change the order.')
            ->columns([
                TextColumn::make('name'), TextColumn::make('model'),
                TextColumn::make('key')->label('Key')->state(fn (AiProvider $r) => filled($r->api_key) ? $r->maskedKey() : 'Add your key'),
                IconColumn::make('is_active')->label('In use')->boolean(),
                IconColumn::make('chat_only')->label('Chat only')->boolean(),
                TextColumn::make('paused_until')->label('Resting until')->state(fn (AiProvider $r) => $r->paused_until?->isFuture() ? $r->paused_until->diffForHumans() : null)->placeholder('-'),
                TextColumn::make('last_ok_at')->label('Last worked')->since()->placeholder('Never'),
                TextColumn::make('last_error')->label('Last problem')->description(fn (AiProvider $r) => $r->last_error_at?->diffForHumans())->placeholder('-'),
            ])
            ->recordActions([
                Action::make('test')->label('Test')->icon('heroicon-o-signal')->visible(fn (AiProvider $r) => filled($r->api_key))->action(function (AiProvider $r) {
                    $problem = app(OpenAiCompatibleBrain::class)->test($r);
                    $problem === null
                        ? Notification::make()->title($r->name.' works')->success()->send()
                        : Notification::make()->title($r->name.' did not work')->body('It '.$problem.'. Check the base URL, the model name and the key.')->danger()->send();
                }),
                EditAction::make(), DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAiProviders::route('/')];
    }
}
