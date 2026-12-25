<?php

namespace App\Filament\Resources\SlowRequests\Pages;

use App\Filament\Resources\SlowRequests\SlowRequestResource;
use Filament\Resources\Pages\ManageRecords;

class ManageSlowRequests extends ManageRecords
{
    protected static string $resource = SlowRequestResource::class;
}
