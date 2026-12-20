<?php

namespace App\Filament\Widgets;

use App\Models\Enquiry;
use App\Models\Host;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/** Which brokers bring the most interest, and how fast they answer. */
class BrokerLeaderboard extends TableWidget
{
    protected static ?int $sort = 5;

    protected static ?string $heading = 'Brokers: enquiries in the last 90 days';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false;
    }

    public function table(Table $table): Table
    {
        $recent = Enquiry::selectRaw('count(*)')->join('islands', 'islands.id', '=', 'enquiries.island_id')->whereColumn('islands.host_id', 'hosts.id')
            ->where('enquiries.created_at', '>=', now()->subDays(90))->where('enquiries.status', '!=', 'flagged');

        return $table
            ->query(fn (): Builder => Host::query()->select('hosts.*')->selectSub($recent, 'recent_enquiries')->where('is_broker', true)->withCount('islands')->orderByDesc('recent_enquiries')->orderByDesc('islands_count'))
            ->columns([
                TextColumn::make('display_name')->label('Broker'),
                TextColumn::make('recent_enquiries')->label('Enquiries'),
                TextColumn::make('islands_count')->label('Islands'),
                TextColumn::make('reply')->label('Replies')->state(fn (Host $record) => $record->responseTimeLabel() ?? 'Not enough data'),
                TextColumn::make('permission_status')->label('Permission')->formatStateUsing(fn (string $state) => Host::PERMISSION[$state] ?? $state),
            ])
            ->paginated([10]);
    }
}
