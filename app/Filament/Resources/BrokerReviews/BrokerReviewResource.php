<?php

namespace App\Filament\Resources\BrokerReviews;

use App\Filament\Resources\BrokerReviews\Pages\ManageBrokerReviews;
use App\Models\BrokerReview;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Buyers' reviews of brokers and owners after a closed deal. Only approved ones show on the host's page. */
class BrokerReviewResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Sales';

    protected static ?string $model = BrokerReview::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static ?string $navigationLabel = 'Broker reviews';

    public static function getNavigationBadge(): ?string
    {
        $count = BrokerReview::where('status', 'pending')->count();

        return $count ? (string) $count : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(120),
            Select::make('rating')->options([5 => '5', 4 => '4', 3 => '3', 2 => '2', 1 => '1'])->required(),
            Textarea::make('body')->rows(5)->maxLength(2000),
            Select::make('status')->options(['pending' => 'Waiting for review', 'approved' => 'Shown', 'rejected' => 'Hidden'])->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('host'))
            ->columns([
                TextColumn::make('host.display_name')->label('Broker or owner')->searchable(),
                TextColumn::make('rating')->formatStateUsing(fn (int $state) => str_repeat('★', $state)),
                TextColumn::make('body')->limit(80)->wrap(),
                TextColumn::make('name')->label('Buyer'),
                TextColumn::make('status')->badge()->color(fn (string $state) => ['approved' => 'success', 'rejected' => 'gray'][$state] ?? 'warning'),
                TextColumn::make('created_at')->dateTime(),
            ])
            ->filters([SelectFilter::make('status')->options(['pending' => 'Waiting for review', 'approved' => 'Shown', 'rejected' => 'Hidden'])])
            ->recordActions([
                Action::make('approve')->label('Show')->icon('heroicon-o-check')->color('success')->visible(fn (BrokerReview $record) => $record->status !== 'approved')
                    ->action(fn (BrokerReview $record) => $record->update(['status' => 'approved'])),
                Action::make('hide')->label('Hide')->icon('heroicon-o-eye-slash')->color('gray')->visible(fn (BrokerReview $record) => $record->status !== 'rejected')
                    ->action(fn (BrokerReview $record) => $record->update(['status' => 'rejected'])),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageBrokerReviews::route('/')];
    }
}
