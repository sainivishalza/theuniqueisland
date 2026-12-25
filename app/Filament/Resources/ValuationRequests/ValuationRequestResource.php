<?php

namespace App\Filament\Resources\ValuationRequests;

use App\Filament\Resources\ValuationRequests\Pages\ManageValuationRequests;
use App\Models\ValuationRequest;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Owners who used "What is my island worth?" on the site: possible new listings. */
class ValuationRequestResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Sales';

    protected static ?string $model = ValuationRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static ?string $navigationLabel = 'Valuation requests';

    public static function getNavigationBadge(): ?string
    {
        $count = ValuationRequest::where('status', 'new')->count();

        return $count ? (string) $count : null;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->modifyQueryUsing(fn (Builder $query) => $query->with('country'))
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('email')->searchable()->copyable(),
                TextColumn::make('country.name')->label('Country'),
                TextColumn::make('area_ha')->label('Hectares'),
                TextColumn::make('island_type')->label('Type'),
                TextColumn::make('estimate_low')->label('Range shown')->formatStateUsing(fn ($state, ValuationRequest $r) => $r->estimate_low ? 'USD '.number_format((float) $r->estimate_low).' to '.number_format((float) $r->estimate_high) : 'Not enough similar listings'),
                TextColumn::make('details')->limit(60)->wrap(),
                TextColumn::make('status')->badge()->formatStateUsing(fn (string $state) => ValuationRequest::STATUSES[$state] ?? $state),
                TextColumn::make('created_at')->dateTime(),
            ])
            ->filters([SelectFilter::make('status')->options(ValuationRequest::STATUSES)])
            ->recordActions([
                Action::make('status')->label('Set status')->icon('heroicon-o-flag')->color('gray')
                    ->schema([Select::make('status')->options(ValuationRequest::STATUSES)->required()])
                    ->fillForm(fn (ValuationRequest $r) => ['status' => $r->status])->action(fn (ValuationRequest $r, array $data) => $r->update(['status' => $data['status']])),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageValuationRequests::route('/')];
    }
}
