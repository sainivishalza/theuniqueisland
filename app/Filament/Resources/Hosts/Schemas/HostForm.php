<?php

namespace App\Filament\Resources\Hosts\Schemas;

use App\Models\Host;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class HostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                SpatieMediaLibraryFileUpload::make('photo')->collection('photo')->label('Public photo')->image()->avatar()->maxSize(5120),
                TextInput::make('display_name')
                    ->required(),
                TextInput::make('company'),
                TextInput::make('website')->url()->maxLength(255)->helperText('Their public website. Islands we find listed there are matched to them.'),
                TextInput::make('licence_no'),
                TextInput::make('feed_url')->label('Listing feed (CSV or XML)')->url()->startsWith('https://')->maxLength(255)
                    ->helperText(fn (?Host $record) => $record?->feed_checked_at ? 'Last read '.$record->feed_checked_at.': '.$record->feed_note : 'Read once a day, only after the broker has agreed. Columns: ref, title, country_code, listing_type, region, area_ha, price, currency, status, description.'),
                Textarea::make('bio')
                    ->columnSpanFull(),
                DateTimePicker::make('verified_at'),
                Toggle::make('is_broker')->label('Broker account'),
                TextInput::make('commission_percent')->label('Our commission %')->numeric()->minValue(0)->maxValue(100)->step(0.01),
                DatePicker::make('agreement_signed_on')->label('Commission agreement signed on')->maxDate(now()),
                TextInput::make('agreement_ref')->label('Where the signed agreement is kept')->maxLength(160),
                TextInput::make('status')
                    ->required()
                    ->default('pending'),
                Select::make('plan_id')->label('Plan')->relationship('currentPlan', 'name')->placeholder('Default plan')->preload()
                    ->helperText('To activate a plan with its end date and an email to the host, use the Set plan action on the list.'),
            ]);
    }
}
