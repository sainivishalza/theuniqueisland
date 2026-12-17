<?php

namespace App\Filament\Resources\Islands\Schemas;

use App\Support\IslandVocab;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

class IslandForm
{
    public const AMENITIES = IslandVocab::AMENITIES;

    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Tabs::make('Island')->columnSpanFull()->persistTabInQueryString()->tabs([
                Tab::make('Basics')->schema([
                    TextInput::make('title.en')->label('Title (English)')->required()->maxLength(160),
                    TextInput::make('tagline.en')->label('Tagline (English)')->maxLength(200),
                    Textarea::make('description.en')->label('Description (English)')->rows(8),
                    Select::make('listing_type')->options(IslandVocab::LISTING_TYPES)->required()->default('sale'),
                    Select::make('status')->options(IslandVocab::STATUSES)->disabled()->dehydrated(false)->helperText('Change it with the Approve, Reject and Change status actions in the list, so approval and expiry rules always apply.'),
                    Select::make('host_id')->relationship('host', 'display_name')->searchable()->preload(),
                    TextInput::make('slug')->helperText('Leave empty to generate from the title.')->unique(ignoreRecord: true),
                ])->columns(2),
                Tab::make('Location')->schema([
                    Select::make('country_code')->label('Country')->relationship('country', 'name')->searchable()->preload(),
                    TextInput::make('region'),
                    TextInput::make('lat')->label('Latitude')->numeric()->minValue(-90)->maxValue(90),
                    TextInput::make('lng')->label('Longitude')->numeric()->minValue(-180)->maxValue(180),
                    TextInput::make('nearest_city'),
                    TextInput::make('distance_to_city_km')->numeric()->suffix('km'),
                ])->columns(2),
                Tab::make('Pricing')->schema([
                    TextInput::make('sale_price')->numeric()->minValue(0),
                    TextInput::make('sale_currency')->default('USD')->maxLength(3),
                    TextInput::make('rent_price_night')->numeric()->minValue(0),
                    TextInput::make('rent_price_week')->numeric()->minValue(0),
                    TextInput::make('rent_currency')->default('USD')->maxLength(3),
                    TextInput::make('min_nights')->numeric()->minValue(1),
                ])->columns(2),
                Tab::make('Details')->schema([
                    TextInput::make('area_ha')->label('Area')->numeric()->suffix('ha'),
                    Select::make('island_type')->options(IslandVocab::ISLAND_TYPES),
                    Select::make('ownership_type')->options(IslandVocab::OWNERSHIP_TYPES),
                    TextInput::make('lease_years')->numeric()->minValue(1),
                    TextInput::make('max_guests')->numeric()->minValue(1),
                    TextInput::make('bedrooms')->numeric()->minValue(0),
                    TextInput::make('bathrooms')->numeric()->minValue(0),
                    CheckboxList::make('amenities')->options(self::AMENITIES)->columns(3)->columnSpanFull(),
                    Textarea::make('rules')->columnSpanFull(),
                    Textarea::make('cancellation_policy')->columnSpanFull(),
                ])->columns(2),
                Tab::make('Media')->schema([
                    SpatieMediaLibraryFileUpload::make('photos')->collection('photos')->multiple()->reorderable()
                        ->image()->imageEditor()->maxSize(10240)->maxFiles(30)->columnSpanFull(),
                    SpatieMediaLibraryFileUpload::make('documents')->collection('documents')->multiple()->downloadable()->visibility('private')
                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])->maxSize(10240)->columnSpanFull(),
                    TextInput::make('video_url')->url()->columnSpanFull(),
                ]),
                Tab::make('SEO')->schema([
                    TextInput::make('meta_title')->maxLength(70),
                    Textarea::make('meta_description')->maxLength(170)->rows(3),
                ]),
                Tab::make('Moderation')->schema([
                    Toggle::make('is_featured'),
                    Toggle::make('is_verified')->label('Ownership verified'),
                    Toggle::make('is_demo')->label('Demo data')->disabled(),
                    DateTimePicker::make('published_at'),
                    DateTimePicker::make('expires_at'),
                ])->columns(2),
            ]),
        ]);
    }
}
