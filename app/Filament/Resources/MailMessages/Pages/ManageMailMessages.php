<?php

namespace App\Filament\Resources\MailMessages\Pages;

use App\Filament\Resources\MailMessages\MailMessageResource;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\Artisan;

class ManageMailMessages extends ManageRecords
{
    protected static string $resource = MailMessageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            MailMessageResource::compose('write')->label('Write email'),
            Action::make('check')->label('Check for new mail')->icon('heroicon-o-arrow-path')->color('gray')->action(function () {
                try {
                    Artisan::call('mail:fetch');
                    Notification::make()->title(trim(Artisan::output()))->success()->send();
                } catch (\Throwable $e) {
                    report($e);
                    Notification::make()->title('Could not read the mailbox')->body('Check the mailbox password on the server.')->danger()->send();
                }
            }),
        ];
    }
}
