<?php

namespace App\Filament\Resources\OwnershipChecks;

use App\Filament\Resources\OwnershipChecks\Pages\ManageOwnershipChecks;
use App\Models\OwnershipCheck;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

/** Every ownership check, newest first: ID checks, registry look-ups, the agent's first checks and lawyers' confirmations. */
class OwnershipCheckResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Sales';

    protected static ?string $model = OwnershipCheck::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?string $navigationLabel = 'Ownership checks';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) OwnershipCheck::where('status', 'needs_review')->count() ?: null;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->modifyQueryUsing(fn ($query) => $query->with(['island', 'host']))
            ->columns([
                TextColumn::make('kind')->badge()->formatStateUsing(fn (string $state) => OwnershipCheck::KINDS[$state] ?? $state),
                TextColumn::make('status')->badge()->formatStateUsing(fn (string $state) => OwnershipCheck::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => ['passed' => 'success', 'failed' => 'danger', 'needs_review' => 'warning'][$state] ?? 'gray'),
                TextColumn::make('island.slug')->label('Listing')->placeholder('-')->limit(30),
                TextColumn::make('host.display_name')->label('Seller')->placeholder('-'),
                TextColumn::make('provider')->label('By')->placeholder('-'),
                TextColumn::make('created_at')->label('Started')->since(),
            ])
            ->filters([SelectFilter::make('kind')->options(OwnershipCheck::KINDS), SelectFilter::make('status')->options(OwnershipCheck::STATUSES)])
            ->recordActions([
                Action::make('details')->icon('heroicon-o-eye')->modalSubmitAction(false)
                    ->modalContent(fn (OwnershipCheck $r) => new HtmlString('<div style="white-space:pre-wrap;line-height:1.6">'.e(self::describe($r)).'</div>')),
            ]);
    }

    public static function describe(OwnershipCheck $check): string
    {
        $d = (array) $check->details;

        return collect([
            OwnershipCheck::KINDS[$check->kind].': '.(OwnershipCheck::STATUSES[$check->status] ?? $check->status),
            $check->notes,
            isset($d['problems']) ? ($d['problems'] ? "To look at:\n- ".implode("\n- ", $d['problems']) : 'Nothing found.') : null,
            isset($d['link']) && $check->status === 'pending' ? 'Link for the seller: '.$d['link'] : null,
            isset($d['url']) ? 'Registry: '.$d['url'] : null,
            isset($d['checklist']) && $d['checklist'] ? "Checklist:\n".$d['checklist'] : null,
            $check->checked_at ? 'Checked: '.$check->checked_at->toFormattedDateString() : null,
        ])->filter()->implode("\n\n");
    }

    public static function getPages(): array
    {
        return ['index' => ManageOwnershipChecks::route('/')];
    }
}
