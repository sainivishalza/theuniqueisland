<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Islands\IslandResource;
use App\Models\Island;
use App\Support\ListingRisk;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** The oldest listings waiting for a moderator, with a button straight to the edit page. */
class WaitingForReview extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Waiting for review (oldest first)';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Island::query()->where('status', 'pending')->with('host')->oldest('updated_at'))
            ->columns([
                TextColumn::make('title')->state(fn (Island $r) => $r->getTranslation('title', 'en'))->wrap(),
                TextColumn::make('host.display_name')->label('Host'),
                TextColumn::make('country_code')->label('Country'),
                TextColumn::make('flags')->label('Check')->state(fn (Island $r) => implode('; ', app(ListingRisk::class)->flags($r)) ?: 'Nothing unusual')->wrap()->color(fn (string $state) => $state === 'Nothing unusual' ? 'gray' : 'warning'),
                TextColumn::make('updated_at')->label('Submitted')->since(),
            ])
            ->recordActions([Action::make('review')->icon('heroicon-o-eye')->url(fn (Island $r) => IslandResource::getUrl('edit', ['record' => $r]))])
            ->paginated([5])->emptyStateHeading('Nothing is waiting for review');
    }
}
