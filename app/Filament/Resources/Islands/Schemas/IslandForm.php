<?php

namespace App\Filament\Resources\Islands\Schemas;

use App\Models\Island;
use App\Models\IslandPanorama;
use App\Rules\EquirectangularImage;
use App\Rules\GlbFile;
use App\Support\IslandVocab;
use App\Support\ListingRisk;
use App\Support\PriceInsight;
use App\Support\StoryScenes;
use App\Support\Tour;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Arr;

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
                    Toggle::make('pin_approximate')->label('Pin is approximate')->helperText('Marks an area named in the listing, not the island itself. Turns off when you move the pin.'),
                    TextInput::make('nearest_city'),
                    TextInput::make('distance_to_city_km')->numeric()->suffix('km'),
                    TextInput::make('nearest_airport')->maxLength(120),
                    TextInput::make('airport_minutes')->label('Travel time from airport (minutes)')->numeric()->minValue(1),
                    TextInput::make('airport_distance_km')->numeric()->suffix('km'),
                    TextInput::make('boat_access')->maxLength(160),
                    TextInput::make('nearest_hospital')->maxLength(160),
                    TextInput::make('hospital_km')->label('Hospital distance (km)')->numeric()->minValue(0),
                    TextInput::make('supply_port')->label('Nearest supply port or harbour')->maxLength(160),
                    TextInput::make('supply_port_km')->label('Supply port distance (km)')->numeric()->minValue(0),
                    TextInput::make('climate')->maxLength(160),
                    DatePicker::make('documents_expire_on')->label('Documents valid until'),
                ])->columns(2),
                Tab::make('Pricing')->schema([
                    TextInput::make('sale_price')->numeric()->minValue(0)->helperText(fn (?Island $record) => $record ? PriceInsight::for($record) : null),
                    TextInput::make('sale_currency')->default('USD')->maxLength(3),
                    DatePicker::make('offers_by')->label('Best offers by (optional date)'),
                    TextInput::make('rent_price_night')->numeric()->minValue(0),
                    TextInput::make('rent_price_week')->numeric()->minValue(0),
                    TextInput::make('rent_price_month')->numeric()->minValue(0),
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
                    Textarea::make('building_rules')->label('What can be built (planning rules from the seller)')->columnSpanFull(),
                    Textarea::make('cancellation_policy')->columnSpanFull(),
                ])->columns(2),
                Tab::make('Media')->schema([
                    SpatieMediaLibraryFileUpload::make('photos')->collection('photos')->multiple()->reorderable()
                        ->image()->imageEditor()->maxSize(10240)->maxFiles(30)->columnSpanFull(),
                    SpatieMediaLibraryFileUpload::make('documents')->collection('documents')->multiple()->downloadable()->visibility('private')
                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])->maxSize(10240)->columnSpanFull(),
                    TextInput::make('video_url')->url()->columnSpanFull(),
                    SpatieMediaLibraryFileUpload::make('captions')->collection('captions')->label('Video captions (.vtt), for .mp4 videos')->acceptedFileTypes(['text/vtt', 'text/plain'])->maxSize(512)->columnSpanFull(),
                ]),
                Tab::make('3D / Tour')->schema([
                    Select::make('tour_mode')->label('Main view')->options(['none' => 'Automatic (whatever material exists)', 'panorama' => '360 photo tour', 'video' => 'Drone video', 'scan' => 'Real 3D scan (I scanned the real island)', 'illustrated' => 'Illustrated 3D (artwork, labelled as such)'])->default('none')
                        ->helperText('Each view is labelled honestly on the island page. "Illustrated 3D" is shown as artwork, never as a photo.'),
                    Toggle::make('story_enabled')->label('Show the "Island Story" page')->helperText('A cinematic scroll page built from this island\'s photos, tour, map and ownership details.'),
                    Repeater::make('story_scenes')->label('Story scenes (order, on/off, caption)')->columnSpanFull()->addable(false)->deletable(false)->reorderable()->collapsible()
                        ->itemLabel(fn (array $state) => ucfirst((string) ($state['key'] ?? '')).(($state['enabled'] ?? true) ? '' : ' (off)'))
                        ->afterStateHydrated(fn (Repeater $component, ?array $state) => $component->state(StoryScenes::normalize($state)))
                        ->helperText('A scene appears only if the island has the material for it (for example the 360 scene needs 360 photos).')
                        ->schema([Hidden::make('key'), Toggle::make('enabled')->default(true), TextInput::make('caption')->maxLength(60)->placeholder('Optional heading, for example The villa')])->columns(2),
                    Repeater::make('panoramas')->relationship('panoramas')->defaultItems(0)->label('360 photos (up to 8)')->maxItems(IslandPanorama::MAX_PER_ISLAND)->orderColumn('sort')->reorderable()->collapsible()->itemLabel(fn (array $state) => $state['label'] ?? '360 photo')->columnSpanFull()
                        ->schema([
                            TextInput::make('label')->required()->maxLength(60)->placeholder('The dock, The villa, The view'),
                            SpatieMediaLibraryFileUpload::make('image')->collection('panorama')->image()->required()->maxSize(12288)->rules([new EquirectangularImage])
                                ->helperText('A 360 photo, twice as wide as tall (for example 6000 x 3000), at most 12 MB. Use the sphere or 360 mode of your phone or 360 camera.'),
                            TextInput::make('default_yaw')->numeric()->minValue(-180)->maxValue(180)->default(0)->label('Start looking (left/right, degrees)'),
                            TextInput::make('default_pitch')->numeric()->minValue(-90)->maxValue(90)->default(0)->label('Start looking (up/down, degrees)'),
                            Repeater::make('hotspots')->label('Arrows to other photos')->defaultItems(0)->maxItems(Tour::MAX_HOTSPOTS)->collapsible()->columnSpanFull()
                                ->helperText('Save the photos first, then choose where each arrow leads. Left/right is -180 to 180, up/down is -90 to 90.')
                                ->schema([
                                    Select::make('target')->label('Leads to')->required()->options(fn (?IslandPanorama $record) => $record ? IslandPanorama::where('island_id', $record->island_id)->where('id', '!=', $record->id)->pluck('label', 'id') : []),
                                    TextInput::make('label')->maxLength(40)->placeholder('Walk to the villa'),
                                    TextInput::make('yaw')->numeric()->minValue(-180)->maxValue(180)->required(),
                                    TextInput::make('pitch')->numeric()->minValue(-90)->maxValue(90)->required()->default(0),
                                ])->columns(4),
                        ])->columns(2),
                    SpatieMediaLibraryFileUpload::make('model')->collection('model')->label('Real 3D scan (.glb, at most 25 MB)')->acceptedFileTypes(['model/gltf-binary', 'application/octet-stream', 'application/x-binary'])
                        ->maxSize(25600)->rules([new GlbFile])->columnSpanFull()
                        ->helperText('From a scanning app such as Polycam or RealityScan. Compress it first so phones can open it quickly.'),
                    Toggle::make('rent_to_buy')->label('Open to rent first, buy later'),
                    Toggle::make('is_private')->label('Private listing (hidden; share with its private link)'),
                    Repeater::make('model_labels')->label('Labels on the 3D model')->maxItems(10)->defaultItems(0)->collapsible()->columnSpanFull()
                        ->helperText('The spot is three numbers, x y z. The host page fills them in by clicking the model.')
                        ->schema([TextInput::make('text')->required()->maxLength(40), TextInput::make('position')->required()->regex('/^-?\d+(\.\d+)?( -?\d+(\.\d+)?){2}$/')])->columns(2),
                    Section::make('How to shoot a 360 photo with your phone')->collapsed()->columnSpanFull()
                        ->description('Open the camera app and choose Panorama or Photo Sphere (Google Camera). Stand still, turn slowly in a full circle, upright, at midday with the sun behind you, with nobody walking through the scene. A 360 camera (Insta360, Ricoh Theta) is easier and sharper.'),
                ]),
                Tab::make('SEO')->schema([
                    TextInput::make('meta_title')->maxLength(70),
                    Textarea::make('meta_description')->maxLength(170)->rows(3),
                ]),
                Tab::make('Moderation')->schema([
                    Toggle::make('is_featured'),
                    Select::make('asset_source')->label('Photos and text came from')->options(['owner' => 'The owner', 'broker_feed' => 'A broker feed', 'own_listing' => 'Our own listing', 'licensed_stock' => 'Licensed stock']),
                    DatePicker::make('permission_date')->label('Permission given on')->maxDate(now()),
                    CheckboxList::make('verification')->label('Verification checklist')->options(Arr::except(Island::VERIFICATION_CHECKS, ['lawyer_confirmed']))->columns(1)
                        ->helperText('The public "Verified" badge appears only when the first two are ticked and a partner lawyer confirmed ownership (Islands, Ownership). It is not a legal guarantee.'),
                    TextInput::make('title_owner_name')->label('Owner\'s name as written on the title')->maxLength(160)->helperText('Used only to compare with the seller\'s ID check and the registry.'),
                    TextInput::make('title_number')->label('Title or parcel number')->maxLength(80),
                    DatePicker::make('site_visited_on')->label('Site visited on')->helperText('Fill in only after our team visited, or independently confirmed the island. Shown as a badge.'),
                    Toggle::make('is_verified')->label('Verified badge (automatic)')->disabled()->dehydrated(false),
                    Textarea::make('risk_flags')->label('Things to check before approving')->rows(3)->disabled()->dehydrated(false)->columnSpanFull()
                        ->afterStateHydrated(fn ($component, ?Island $record) => $component->state($record ? (implode("\n", app(ListingRisk::class)->flags($record)) ?: 'Nothing unusual found.') : '')),
                    Toggle::make('is_demo')->label('Demo data')->disabled(),
                    DateTimePicker::make('published_at'),
                    DateTimePicker::make('expires_at'),
                ])->columns(2),
            ]),
        ]);
    }
}
