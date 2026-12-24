<?php

namespace App\Filament\Support;

use Closure;
use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Model;

/**
 * Opens one row and shows every detail in full, so long text is never only a cut-off column.
 * Give the table ->recordAction(ReadAction::NAME) too, so clicking the row opens it.
 */
class ReadAction
{
    public const NAME = 'read';

    /** @param Closure(Model): array<string, mixed> $details label => value; empty values are left out */
    public static function make(Closure $details): Action
    {
        return Action::make(self::NAME)->label('Read')->icon('heroicon-o-eye')->color('gray')
            ->modalHeading('Details')->modalSubmitAction(false)->modalCancelActionLabel('Close')
            ->modalContent(fn (Model $record) => view('filament.read', ['details' => array_filter($details($record), fn ($value) => filled($value))]));
    }
}
