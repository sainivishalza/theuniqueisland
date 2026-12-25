<?php

namespace App\Filament\Resources\Pages\Tables;

use App\Actions\Seo\TranslateGuide;
use App\Models\Page;
use App\Support\Agent\AgentUnavailable;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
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
            ->recordActions([Action::make('preview')->icon('heroicon-o-eye')->color('gray')->url(fn (Page $record) => route('admin.page-preview', $record->id))->openUrlInNewTab(), EditAction::make(),
                Action::make('translate')->label('Translate')->icon('heroicon-o-language')->color('gray')->visible(fn (Page $record) => $record->kind === 'guide')
                    ->modalDescription('The AI writes a draft in the language you pick. It stays unpublished until you have read it.')
                    ->schema([Select::make('locale')->label('Language')->options(collect(config('app.supported_locales'))->reject(fn ($l) => $l === 'en')->mapWithKeys(fn ($l) => [$l => \Locale::getDisplayLanguage($l, 'en')])->all())->required()])
                    ->action(function (Page $record, array $data) {
                        try {
                            app(TranslateGuide::class)($record, $data['locale']);
                            Notification::make()->title('Draft saved. Read it, then publish it.')->success()->send();
                        } catch (AgentUnavailable) {
                            Notification::make()->title('The AI assistant is not available right now')->warning()->send();
                        }
                    })])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
