<?php

namespace App\Filament\Resources\CountryGuides;

use App\Filament\Resources\CountryGuides\Pages\ManageCountryGuides;
use App\Models\Country;
use App\Models\CountryGuide;
use App\Models\Provider;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Buying guides per country: foreign ownership rules, the company route, a visa note. Written or approved by the owner after a
 * partner firm checked it; buyers and the agent see only approved guides, with the date. Any edit sends a guide back to draft.
 */
class CountryGuideResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Content';

    protected static ?string $model = CountryGuide::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?string $navigationLabel = 'Country buying guides';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('country_code')->label('Country')->required()->searchable()->options(fn () => Country::orderBy('name')->pluck('name', 'code'))->unique(ignoreRecord: true),
            Textarea::make('foreign_ownership')->label('Can foreigners own land or islands there?')->required()->rows(5)->maxLength(3000),
            Textarea::make('company_route')->label('Buying through a company (if that is the usual way)')->rows(4)->maxLength(3000),
            Textarea::make('visa_note')->label('Visa or residency note')->rows(3)->maxLength(2000)->helperText('Buying property usually does not give a visa. Say what the firm told you.'),
            TextInput::make('legal_fee_percent')->label('Typical legal fees (% of price)')->numeric()->minValue(0)->maxValue(30)->step(0.01)->helperText('Only a figure the partner firm gave you. Fills the cost calculator for this country.'),
            TextInput::make('transfer_tax_percent')->label('Typical transfer tax and duties (% of price)')->numeric()->minValue(0)->maxValue(50)->step(0.01),
            TextInput::make('cost_note')->label('Note on these costs')->maxLength(500)->helperText('For example: who usually pays which part, or what is left out.'),
            Select::make('checked_by_provider_id')->label('Checked by partner firm')->options(fn () => Provider::published()->where('kind', 'lawyer')->orderBy('name')->pluck('name', 'id'))->searchable(),
            DatePicker::make('checked_on')->label('Firm checked it on')->maxDate(now()),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn ($query) => $query->with('checkedBy'))->defaultSort('country_code')
            ->columns([
                TextColumn::make('country_code')->label('Country')->searchable(),
                TextColumn::make('status')->badge()->color(fn (string $state) => $state === 'approved' ? 'success' : 'warning'),
                TextColumn::make('checkedBy.name')->label('Checked by')->placeholder('Not checked yet'),
                TextColumn::make('checked_on')->date('j M Y')->placeholder('-'),
                TextColumn::make('approved_at')->label('Approved')->date('j M Y')->placeholder('-'),
            ])
            ->recordActions([
                EditAction::make()->mutateDataUsing(fn (array $data) => $data + ['status' => 'draft', 'approved_at' => null, 'approved_by' => null]),
                Action::make('approve')->label('Approve and show to buyers')->icon('heroicon-o-check-badge')->color('success')->requiresConfirmation()
                    ->visible(fn (CountryGuide $r) => $r->status !== 'approved')
                    ->action(function (CountryGuide $r) {
                        if (! $r->checked_by_provider_id || ! $r->checked_on) {
                            Notification::make()->title('A partner firm must check it first. Add the firm and the date.')->danger()->send();

                            return;
                        }
                        $r->update(['status' => 'approved', 'approved_at' => now(), 'approved_by' => auth()->id()]);
                    }),
                Action::make('unpublish')->label('Hide from buyers')->color('gray')->visible(fn (CountryGuide $r) => $r->status === 'approved')
                    ->action(fn (CountryGuide $r) => $r->update(['status' => 'draft', 'approved_at' => null])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCountryGuides::route('/')];
    }
}
