<?php

namespace App\Filament\Resources\CallbackRequests;

use App\Filament\Resources\CallbackRequests\Pages\ListCallbackRequests;
use App\Filament\Support\ReadAction;
use App\Models\CallbackRequest;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** People who asked to be called. Mark them done once you have phoned; delete after the retention period you set for yourself. */
class CallbackRequestResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Sales';

    protected static ?string $model = CallbackRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected static ?string $navigationLabel = 'Call-back requests';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->recordAction(ReadAction::NAME)->columns([
            TextColumn::make('name')->searchable(['name', 'email'])->description(fn (CallbackRequest $r) => $r->email), TextColumn::make('phone')->searchable(),
            TextColumn::make('topic')->formatStateUsing(fn ($state) => CallbackRequest::TOPICS[$state] ?? $state),
            TextColumn::make('preferred_time')->placeholder('-'), TextColumn::make('message')->limit(120)->wrap()->extraCellAttributes(['style' => 'min-width:18rem'])->placeholder('-'),
            TextColumn::make('status')->badge()->color(fn ($state) => $state === 'new' ? 'warning' : 'success'), TextColumn::make('created_at')->dateTime()->sortable(),
        ])->filters([SelectFilter::make('status')->options(['new' => 'New', 'done' => 'Done'])])
            ->recordActions([ReadAction::make(fn (CallbackRequest $r) => [
                'Name' => $r->name, 'Phone' => $r->phone, 'Email' => $r->email, 'About' => CallbackRequest::TOPICS[$r->topic] ?? $r->topic,
                'Best time to call' => $r->preferred_time, 'Asked on' => $r->created_at?->format('j M Y, H:i').' UTC', 'Message' => $r->message,
            ]), Action::make('done')->label('Mark done')->icon('heroicon-o-check')->visible(fn (CallbackRequest $r) => $r->status === 'new')->action(fn (CallbackRequest $r) => $r->update(['status' => 'done'])), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListCallbackRequests::route('/')];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'phone', 'email'];
    }

    public static function getGlobalSearchResultTitle(Model $record): string
    {
        return 'Call: '.$record->name;
    }
}
