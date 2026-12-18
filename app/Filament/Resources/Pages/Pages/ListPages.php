<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Actions\Content\CreateCountryGuide;
use App\Filament\Resources\Pages\PageResource;
use App\Models\Country;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ListRecords;

class ListPages extends ListRecords
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('countryGuide')->label('New country guide')
                ->schema([Select::make('country')->options(fn () => Country::orderBy('name')->pluck('name', 'code'))->searchable()->required()])
                ->action(function (array $data) {
                    $page = app(CreateCountryGuide::class)(Country::where('code', $data['country'])->firstOrFail());

                    return redirect(PageResource::getUrl('edit', ['record' => $page]));
                }),
            CreateAction::make(),
        ];
    }
}
