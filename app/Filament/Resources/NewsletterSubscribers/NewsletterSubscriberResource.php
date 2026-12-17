<?php

namespace App\Filament\Resources\NewsletterSubscribers;

use App\Exports\ArrayExport;
use App\Filament\Resources\NewsletterSubscribers\Pages\ListNewsletterSubscribers;
use App\Models\NewsletterSubscriber;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;

/** Read-only list of subscribers: people subscribe themselves, so admins can only export and delete (erasure requests). */
class NewsletterSubscriberResource extends Resource
{
    protected static ?string $model = NewsletterSubscriber::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|\UnitEnum|null $navigationGroup = 'Content';

    protected static ?string $navigationLabel = 'Newsletter';

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([
            TextColumn::make('email')->searchable(),
            IconColumn::make('confirmed_at')->label('Confirmed')->boolean()->state(fn (NewsletterSubscriber $r) => $r->confirmed_at !== null),
            IconColumn::make('unsubscribed_at')->label('Unsubscribed')->boolean()->state(fn (NewsletterSubscriber $r) => $r->unsubscribed_at !== null),
            TextColumn::make('source'),
            TextColumn::make('created_at')->dateTime()->sortable(),
        ])->filters([
            TernaryFilter::make('active')->label('Can be mailed')->queries(
                true: fn ($q) => $q->whereNotNull('confirmed_at')->whereNull('unsubscribed_at'),
                false: fn ($q) => $q->where(fn ($w) => $w->whereNull('confirmed_at')->orWhereNotNull('unsubscribed_at')),
            ),
        ])->headerActions([
            Action::make('export')->label('Export mailable addresses (CSV)')->icon('heroicon-o-arrow-down-tray')->action(function () {
                $rows = NewsletterSubscriber::whereNotNull('confirmed_at')->whereNull('unsubscribed_at')->orderBy('email')->get()->map(fn ($s) => [$s->email, $s->locale, $s->confirmed_at->toDateString()])->all();

                return Excel::download(new ArrayExport(['email', 'locale', 'confirmed_on'], $rows), 'newsletter-'.now()->format('Ymd').'.csv', ExcelWriter::CSV);
            }),
        ])->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()->label('Delete (erasure request)')])]);
    }

    public static function getPages(): array
    {
        return ['index' => ListNewsletterSubscribers::route('/')];
    }
}
