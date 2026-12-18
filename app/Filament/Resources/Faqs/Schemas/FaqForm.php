<?php

namespace App\Filament\Resources\Faqs\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class FaqForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('question.en')->label('Question')->required()->columnSpanFull(),
            Textarea::make('answer.en')->label('Answer')->required()->rows(5)->columnSpanFull(),
            TextInput::make('answered_by')->label('Answered by (a real expert who agreed to be named)')->maxLength(120),
            TextInput::make('answered_by_role')->label('Their role and credential')->maxLength(160),
            TextInput::make('sort')->numeric()->default(0),
        ]);
    }
}
