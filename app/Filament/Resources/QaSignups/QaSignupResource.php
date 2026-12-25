<?php

namespace App\Filament\Resources\QaSignups;

use App\Filament\Resources\QaSignups\Pages\ManageQaSignups;
use App\Models\QaSignup;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** People who signed up for the monthly live Q&A, with the questions they sent in advance. Switch the page on and set the date in System, Panels. */
class QaSignupResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Sales';

    protected static ?string $model = QaSignup::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedVideoCamera;

    protected static ?string $navigationLabel = 'Live Q&A sign-ups';

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('session_on')->date()->label('Session')->placeholder('Date not set'),
                TextColumn::make('name')->searchable(),
                TextColumn::make('email')->searchable()->copyable(),
                TextColumn::make('question')->limit(80)->wrap(),
                TextColumn::make('created_at')->dateTime()->label('Signed up'),
            ])
            ->filters([SelectFilter::make('session_on')->label('Session')->options(fn () => QaSignup::whereNotNull('session_on')->distinct()->orderByDesc('session_on')->pluck('session_on')->mapWithKeys(fn ($d) => [$d->toDateString() => $d->format('j M Y')])->all())])
            ->recordActions([DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageQaSignups::route('/')];
    }
}
