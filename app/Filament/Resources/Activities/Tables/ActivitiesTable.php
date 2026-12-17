<?php

namespace App\Filament\Resources\Activities\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Spatie\Activitylog\Models\Activity;

class ActivitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([
            TextColumn::make('created_at')->dateTime()->sortable(),
            TextColumn::make('causer.name')->label('By')->placeholder('system')->searchable(),
            TextColumn::make('description')->badge(),
            TextColumn::make('subject_type')->label('Record')->formatStateUsing(fn (?string $state, Activity $r) => class_basename((string) $state).' #'.$r->subject_id),
            TextColumn::make('changes')->state(fn (Activity $r) => collect($r->properties['attributes'] ?? [])->map(fn ($v, $k) => $k.': '.(is_scalar($v) ? $v : json_encode($v)))->implode(', '))->limit(60)->wrap(),
        ])->filters([
            SelectFilter::make('description')->options(['created' => 'Created', 'updated' => 'Updated', 'deleted' => 'Deleted']),
        ])->recordActions([ViewAction::make()]);
    }
}
