<?php

namespace App\Filament\Resources\Enquiries\Pages;

use App\Exports\Lists;
use App\Filament\Resources\Enquiries\EnquiryResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Maatwebsite\Excel\Facades\Excel;

class ListEnquiries extends ListRecords
{
    protected static string $resource = EnquiryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')->label('Export to Excel')->icon('heroicon-o-arrow-down-tray')->color('gray')
                ->visible(fn () => auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false)
                ->action(fn () => Excel::download(Lists::enquiries(), 'enquiries-'.now()->format('Ymd').'.xlsx')),
            CreateAction::make(),
        ];
    }
}
