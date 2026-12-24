<?php

namespace App\Filament\Resources\PlanRequests;

use App\Actions\Plans\ActivatePlan;
use App\Filament\Resources\PlanRequests\Pages\ListPlanRequests;
use App\Filament\Support\ReadAction;
use App\Models\PlanRequest;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;

/** Hosts asking for a paid plan. Invoice them outside the site, then press Activate when it is paid. */
class PlanRequestResource extends Resource
{
    protected static ?string $model = PlanRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static ?string $navigationLabel = 'Plan requests';

    protected static string|\UnitEnum|null $navigationGroup = 'Brokers';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->recordAction(ReadAction::NAME)->columns([
            TextColumn::make('host.display_name')->label('Host')->searchable(), TextColumn::make('plan.name')->label('Plan'),
            TextColumn::make('price')->state(fn (PlanRequest $r) => $r->plan->currency.' '.number_format((float) $r->plan->price, 2)),
            TextColumn::make('note')->limit(120)->wrap()->extraCellAttributes(['style' => 'min-width:18rem'])->placeholder('-'), TextColumn::make('status')->badge()->color(fn ($state) => match ($state) {
                'pending' => 'warning', 'activated' => 'success', default => 'gray'
            }),
            TextColumn::make('created_at')->dateTime()->sortable(),
        ])->filters([SelectFilter::make('status')->options(['pending' => 'Pending', 'activated' => 'Activated', 'declined' => 'Declined'])->default('pending')])
            ->recordActions([
                ReadAction::make(fn (PlanRequest $r) => ['Host' => $r->host?->display_name, 'Plan' => $r->plan?->name, 'Asked on' => $r->created_at?->format('j M Y, H:i').' UTC', 'Note' => $r->note]),
                Action::make('activate')->icon('heroicon-o-check-circle')->color('success')->visible(fn (PlanRequest $r) => $r->status === 'pending')
                    ->modalDescription('Press this once the host has paid. The host is emailed.')
                    ->schema(fn (PlanRequest $r) => [DatePicker::make('ends_on')->label('Plan ends on')->default($r->plan->period_days ? now()->addDays($r->plan->period_days) : null)->helperText('Empty means it never ends.')])
                    ->action(fn (PlanRequest $r, array $data) => app(ActivatePlan::class)($r->host, $r->plan, ! empty($data['ends_on']) ? Carbon::parse($data['ends_on'])->endOfDay() : null, $r)),
                Action::make('decline')->icon('heroicon-o-x-circle')->color('danger')->visible(fn (PlanRequest $r) => $r->status === 'pending')->requiresConfirmation()
                    ->action(fn (PlanRequest $r) => $r->update(['status' => 'declined', 'handled_at' => now()])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListPlanRequests::route('/')];
    }
}
