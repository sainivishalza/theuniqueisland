<?php

namespace App\Filament\Resources\IslandQuestions\Pages;

use App\Filament\Resources\IslandQuestions\IslandQuestionResource;
use Filament\Resources\Pages\ListRecords;

class ListIslandQuestions extends ListRecords
{
    protected static string $resource = IslandQuestionResource::class;
}
