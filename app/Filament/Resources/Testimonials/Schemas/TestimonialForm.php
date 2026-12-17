<?php

namespace App\Filament\Resources\Testimonials\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class TestimonialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('author')->required(), TextInput::make('role'),
            Textarea::make('quote')->required()->columnSpanFull()->rows(3),
            TextInput::make('rating')->numeric()->minValue(1)->maxValue(5)->default(5),
        ]);
    }
}
