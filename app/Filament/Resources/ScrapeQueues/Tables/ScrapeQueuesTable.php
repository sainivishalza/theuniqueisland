<?php

namespace App\Filament\Resources\ScrapeQueues\Tables;

use App\Models\ScrapeQueue;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class ScrapeQueuesTable
{
    public static function configure(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([
            TextColumn::make('facts.title')->label('Title')->searchable(query: fn ($query, $search) => $query->where('facts', 'like', "%{$search}%"))->wrap(),
            TextColumn::make('facts.country')->label('Country'),
            TextColumn::make('price')->state(fn (ScrapeQueue $r) => trim(($r->facts['currency'] ?? '').' '.($r->facts['price'] ?? '')) ?: null)->placeholder('n/a'),
            TextColumn::make('facts.size_ha')->label('Size (ha)')->placeholder('n/a'),
            TextColumn::make('source')->toggleable(),
            TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                'permission' => 'success', 'contacted' => 'info', 'rejected' => 'danger', default => 'warning',
            }),
            TextColumn::make('source_url')->label('Link')->limit(30)->url(fn (ScrapeQueue $r) => $r->source_url, shouldOpenInNewTab: true)->toggleable(),
        ])->filters([
            SelectFilter::make('status')->options(['new' => 'New', 'contacted' => 'Contacted', 'permission' => 'Permission', 'rejected' => 'Rejected']),
            SelectFilter::make('source')->options(fn () => ScrapeQueue::query()->distinct()->pluck('source', 'source')->all()),
        ])->recordActions([
            Action::make('outreach')->label('Outreach text')->icon('heroicon-o-envelope')
                ->modalHeading('Invitation to list (copy and send yourself)')->modalSubmitAction(false)->modalCancelActionLabel('Close')
                ->modalContent(fn (ScrapeQueue $r) => view('admin.outreach', ['lead' => $r])),
            Action::make('contacted')->icon('heroicon-o-paper-airplane')->visible(fn (ScrapeQueue $r) => $r->status === 'new')
                ->action(fn (ScrapeQueue $r) => $r->update(['status' => 'contacted'])),
            Action::make('permission')->label('Got permission')->icon('heroicon-o-check-circle')->color('success')->visible(fn (ScrapeQueue $r) => in_array($r->status, ['new', 'contacted'], true))
                ->action(fn (ScrapeQueue $r) => $r->update(['status' => 'permission'])),
            EditAction::make(),
        ])->toolbarActions([BulkActionGroup::make([
            BulkAction::make('reject')->icon('heroicon-o-x-circle')->requiresConfirmation()->action(fn (Collection $records) => $records->each->update(['status' => 'rejected'])),
            DeleteBulkAction::make(),
        ])]);
    }
}
