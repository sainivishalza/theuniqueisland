<?php

namespace App\Filament\Resources\Providers;

use App\Actions\Deals\InvitePartner;
use App\Filament\Resources\Providers\Pages\ManageProviders;
use App\Models\Country;
use App\Models\Provider;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Password;

class ProviderResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Brokers';

    protected static ?string $model = Provider::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?string $navigationLabel = 'Directory';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('kind')->options(Provider::KINDS)->default('lawyer')->required(),
            TextInput::make('name')->required()->maxLength(120),
            Select::make('country_code')->label('Country')->options(fn () => Country::orderBy('name')->pluck('name', 'code'))->searchable(),
            TextInput::make('role')->maxLength(160),
            TextInput::make('languages')->maxLength(120),
            TextInput::make('contact')->label('Public email, phone or website')->required()->maxLength(160),
            TextInput::make('fee_note')->label('Fees (only what they told you)')->maxLength(160),
            TextInput::make('email')->label('Business email for our invitation')->email()->maxLength(160)
                ->helperText('Only an address the firm publishes for enquiries. The agent drafts one invitation; you send it.'),
            CheckboxList::make('services')->label('What the firm handles (only what their own pages say)')->options(Provider::SERVICES)->columns(3)
                ->helperText('Buyers from another country may need immigration help, and some countries need a company to own land.'),
            Select::make('countries_served')->label('Other countries the firm serves')->multiple()->options(fn () => Country::orderBy('name')->pluck('name', 'code'))->searchable(),
            TextInput::make('jurisdiction')->maxLength(160)->placeholder('e.g. Philippines, Palawan'),
            TextInput::make('bar_registration')->label('Bar or law society registration')->maxLength(160)->helperText('Check it on the official register before publishing.'),
            TextInput::make('source_url')->label('Where you found them')->url()->maxLength(255),
            TextInput::make('island_experience')->label('Island or coastal property experience (from their own pages)')->maxLength(300),
            Select::make('invite_status')->label('Invitation')->options(['none' => 'Not invited', 'sent' => 'Invited, no reply yet', 'replied' => 'Replied', 'interested' => 'Interested', 'agreed' => 'Agreed', 'declined' => 'Said no: never contact'])->default('none')->required(),
            DatePicker::make('consented_on')->label('Agreed to be listed on')->maxDate(now())->required(fn (Get $get) => (bool) $get('is_published')),
            Toggle::make('is_published')->live()->helperText('Shown on the public directory. Only after they agreed and you checked their registration.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->searchable(), TextColumn::make('kind'), TextColumn::make('country_code'),
            TextColumn::make('services')->badge()->formatStateUsing(fn (?string $state) => Provider::SERVICES[$state] ?? $state)->placeholder('-'),
            TextColumn::make('invite_status')->label('Invitation')->badge(), IconColumn::make('is_published')->boolean(),
        ])->recordActions([
            Action::make('invitePartner')->label('Invite to partner area')->icon('heroicon-o-key')->requiresConfirmation()
                ->modalDescription('Emails this firm a link to set its password. In its partner area it sees only the deals you put it on, and talks there with the buyer and you.')
                ->visible(fn (Provider $r) => $r->is_published && filled($r->email))
                ->action(function (Provider $r) {
                    try {
                        $status = app(InvitePartner::class)($r);
                    } catch (\RuntimeException $e) {
                        Notification::make()->title('Not invited')->body($e->getMessage())->warning()->send();

                        return;
                    }
                    Notification::make()->title($status === Password::RESET_LINK_SENT ? 'Invitation sent' : 'Not sent: try again in a minute')->{$status === Password::RESET_LINK_SENT ? 'success' : 'warning'}()->send();
                }),
            EditAction::make(), DeleteAction::make(),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageProviders::route('/')];
    }
}
