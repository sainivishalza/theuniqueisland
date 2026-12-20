<?php

namespace App\Filament\Resources\Pages\Schemas;

use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('title.en')->label('Title')->required()->maxLength(160),
            TextInput::make('slug')->required()->alphaDash()->unique(ignoreRecord: true)
                ->helperText('Use "home" for the blocks shown on the home page. Public URL: /slug (guides: /guides/slug).'),
            Select::make('kind')->options(['page' => 'Page', 'guide' => 'Guide', 'news' => 'News post', 'story' => 'Owner story (only a real, agreed one)', 'language' => 'Translation of a guide (address ends in --es, --fr …)'])->default('page')->required(),
            Toggle::make('is_published')->default(true),
            TextInput::make('meta_title')->maxLength(70),
            Textarea::make('meta_description')->maxLength(170)->rows(2),
            Builder::make('blocks')->columnSpanFull()->collapsible()->blockNumbers(false)->blocks([
                Block::make('hero')->label('Hero')->schema([
                    TextInput::make('heading')->required(), TextInput::make('subheading'), TextInput::make('image')->label('Background image URL')->url(),
                    TextInput::make('cta_label'), TextInput::make('cta_url'),
                ]),
                Block::make('heading')->label('Heading')->schema([TextInput::make('text')->required()]),
                Block::make('text')->label('Text (Markdown)')->schema([MarkdownEditor::make('text')->required()]),
                Block::make('list')->label('Bullet list')->schema([Repeater::make('items')->simple(TextInput::make('item')->required())->addActionLabel('Add item')]),
                Block::make('image_text')->label('Image + text')->schema([
                    TextInput::make('image')->label('Image URL')->url()->required(), TextInput::make('heading'), MarkdownEditor::make('text'),
                    Select::make('side')->options(['left' => 'Image left', 'right' => 'Image right'])->default('left'),
                ]),
                Block::make('island_grid')->label('Island grid')->schema([
                    TextInput::make('title')->default('Featured islands'), TextInput::make('count')->numeric()->default(6)->minValue(1)->maxValue(24),
                    TextInput::make('country')->label('Country code (optional)')->maxLength(2), Toggle::make('featured_only')->default(true),
                ]),
                Block::make('country_tiles')->label('Country tiles')->schema([TextInput::make('title')->default('Destinations')]),
                Block::make('faq')->label('FAQ')->schema([TextInput::make('title')->default('Questions'), TextInput::make('count')->numeric()->default(6)]),
                Block::make('cta')->label('Call to action')->schema([
                    TextInput::make('heading')->required(), Textarea::make('text')->rows(2), TextInput::make('button_label')->required(), TextInput::make('button_url')->required(),
                ]),
                Block::make('testimonials')->label('Testimonials')->schema([TextInput::make('title')->default('What people say'), TextInput::make('count')->numeric()->default(3)]),
                Block::make('stats')->label('Stats')->schema([
                    Repeater::make('items')->schema([TextInput::make('label')->required(), TextInput::make('value')->required()])->columns(2),
                ]),
                Block::make('html')->label('Raw HTML (trusted admins only)')->schema([
                    Textarea::make('html')->required()->rows(8)->helperText('Rendered as-is. Never paste code you do not trust.'),
                ]),
            ]),
        ]);
    }
}
