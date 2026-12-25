<?php

namespace App\Filament\Pages;

use App\Settings\PanelSettings;
use BackedEnum;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/** Switches for the extra parts of the buyer account, the host and broker dashboard, and the partner firm area. */
class ManagePanels extends SettingsPage
{
    protected static string $settings = PanelSettings::class;

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?string $navigationLabel = 'Panels';

    protected static ?string $title = 'Buyer, host and partner panels';

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Buyer account')->schema([
                Toggle::make('buyer_wanted_posts')->label('Their island wanted posts')->helperText('Posts made with their email, with how many replies came in, and a button to close a post once they found an island.'),
            ]),
            Section::make('Host and broker dashboard')->schema([
                Toggle::make('host_wanted_matches')->label('Buyers looking for islands like theirs')->helperText('Counts island wanted posts on the board for the countries and kind (sale or rent) of their listings, with a link to answer.'),
            ]),
            Section::make('Host plans')->schema([
                Toggle::make('free_plans')->label('Every plan is free for everyone')
                    ->helperText('No price is shown or asked for, there is no island limit and no plan ends. A featured plan still waits for you to switch it on, at no cost. The site earns only commission on closed deals. Prices you set under Plans are kept for later.'),
            ]),
            Section::make('Partner websites')->schema([
                Toggle::make('partner_sites')->label('Other websites can apply to show our islands, and the islands widget works')
                    ->helperText('The page /partners explains it and takes applications. You approve each website in System, Partner websites and API keys.'),
            ]),
            Section::make('Partner firm area')->schema([
                Toggle::make('partner_profile_edit')->label('Firms can update their services, countries and languages')
                    ->helperText('Publishing in the directory still needs you. Their name, contact and fee note stay as you set them.'),
            ]),
        ]);
    }
}
