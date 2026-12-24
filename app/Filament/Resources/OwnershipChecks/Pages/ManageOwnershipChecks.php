<?php

namespace App\Filament\Resources\OwnershipChecks\Pages;

use App\Filament\Resources\OwnershipChecks\OwnershipCheckResource;
use Filament\Resources\Pages\ManageRecords;

class ManageOwnershipChecks extends ManageRecords
{
    protected static string $resource = OwnershipCheckResource::class;
}
