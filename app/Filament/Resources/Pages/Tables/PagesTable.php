<?php

namespace App\Filament\Resources\Pages\Tables;

use App\Models\Page;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PagesTable
{
    public static function configure(Table $table): Table
    {
        return $table->defaultSort('updated_at', 'desc')->columns([
            TextColumn::make('title')->state(fn (Page $r) => $r->getTranslation('title', 'en')),
            TextColumn::make('slug')->searchable(),
            TextColumn::make('kind')->badge(),
            IconColumn::make('is_published')->boolean(),
            TextColumn::make('updated_at')->dateTime()->sortable(),
        ])->filters([SelectFilter::make('kind')->options(['page' => 'Page', 'guide' => 'Guide', 'news' => 'News post', 'story' => 'Owner story'])])
            ->recordActions([Action::make('preview')->icon('heroicon-o-eye')->color('gray')->url(fn (Page $record) => route('admin.page-preview', $record->id))->openUrlInNewTab(), EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
