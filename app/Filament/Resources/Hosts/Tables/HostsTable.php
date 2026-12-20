<?php

namespace App\Filament\Resources\Hosts\Tables;

use App\Actions\Hosts\ReviewHostApplication;
use App\Actions\Plans\ActivatePlan;
use App\Filament\Resources\Islands\IslandResource;
use App\Models\Host;
use App\Models\Plan;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;

class HostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('islands_count')->label('Islands')->counts('islands')->sortable()
                    ->url(fn ($record) => IslandResource::getUrl('index', ['filters' => ['host_id' => ['value' => $record->id]]])),
                TextColumn::make('user.name')
                    ->searchable(),
                TextColumn::make('display_name')
                    ->searchable(),
                TextColumn::make('company')
                    ->searchable(),
                TextColumn::make('licence_no')
                    ->searchable(),
                TextColumn::make('verified_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'approved' => 'success', 'pending' => 'warning', default => 'danger',
                })->searchable(),
                TextColumn::make('currentPlan.name')->label('Plan')->placeholder('Free')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('approve')->icon('heroicon-o-check-circle')->color('success')
                    ->visible(fn (Host $r) => $r->status !== 'approved')->requiresConfirmation()
                    ->action(fn (Host $r) => app(ReviewHostApplication::class)->approve($r)),
                Action::make('reject')->icon('heroicon-o-x-circle')->color('danger')
                    ->visible(fn (Host $r) => $r->status === 'pending')->requiresConfirmation()
                    ->action(fn (Host $r) => app(ReviewHostApplication::class)->reject($r)),
                Action::make('set_plan')->label('Set plan')->icon('heroicon-o-rectangle-stack')
                    ->schema([Select::make('plan_id')->label('Plan')->options(fn () => Plan::orderBy('sort')->pluck('name', 'id'))->required(), DatePicker::make('ends_on')->label('Ends on (empty: the plan\'s own length)')])
                    ->action(fn (Host $r, array $data) => app(ActivatePlan::class)($r, Plan::findOrFail($data['plan_id']), ! empty($data['ends_on']) ? Carbon::parse($data['ends_on'])->endOfDay() : null)),
                Action::make('document')->label('ID document')->icon('heroicon-o-document')
                    ->visible(fn (Host $r) => $r->getFirstMedia('id_document') !== null)
                    ->action(fn (Host $r) => response()->download($r->getFirstMedia('id_document')->getPath(), $r->getFirstMedia('id_document')->file_name)),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
