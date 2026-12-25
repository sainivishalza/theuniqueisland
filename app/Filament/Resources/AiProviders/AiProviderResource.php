<?php

namespace App\Filament\Resources\AiProviders;

use App\Filament\Resources\AiProviders\Pages\ManageAiProviders;
use App\Models\AiProvider;
use App\Support\Agent\OpenAiCompatibleBrain;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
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
            TextInput::make('name')->required()->maxLength(60)->placeholder('OpenRouter'),
            TextInput::make('base_url')->label('Base URL')->required()->url()->maxLength(255)->rule('starts_with:https://')
                ->placeholder('https://openrouter.ai/api/v1')->helperText('The address that ends just before /chat/completions. It must speak the OpenAI-compatible format.'),
            TextInput::make('model')->required()->maxLength(120)->placeholder('openrouter/free'),
            TextInput::make('api_key')->label('API key')->password()->revealable(false)->autocomplete('new-password')->maxLength(500)
                ->required(fn (string $operation) => $operation === 'create')
                ->formatStateUsing(fn () => null)->dehydrated(fn ($state) => filled($state))
                ->helperText(fn (?AiProvider $record) => filled($record?->api_key) ? 'Saved key ends in '.$record->maskedKey().'. Leave empty to keep it.'
                    : 'Stored encrypted. You will not see it again.'.(($page = $record?->keyPage()) ? ' Get a key at '.$page : '')),
            Toggle::make('is_active')->label('In use')->default(true),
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
