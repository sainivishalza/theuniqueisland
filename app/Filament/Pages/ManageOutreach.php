<?php

namespace App\Filament\Pages;

use App\Console\Commands\FindOutreachLeads;
use App\Settings\OutreachSettings;
use App\Support\Agent\Outreach;
use App\Support\Outreach\WebSearch;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Throwable;

/** The broker and lawyer finder: whether it runs, whether it sends by itself, which search service it uses and what it searches for. The key is never shown again. */
class ManageOutreach extends SettingsPage
{
    protected static string $settings = OutreachSettings::class;

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static ?string $navigationLabel = 'Broker and lawyer finder';

    protected static ?string $title = 'Broker and lawyer finder';

    public bool $keySaved = false;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false;
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $this->keySaved = filled($data['search_api_key'] ?? null);
        $data['search_api_key'] = null;
        $data['broker_searches'] = implode("\n", $data['broker_searches'] ?? []);
        $data['lawyer_searches'] = implode("\n", $data['lawyer_searches'] ?? []);

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['search_api_key'] = filled($data['search_api_key'] ?? null) ? trim((string) $data['search_api_key']) : app(OutreachSettings::class)->search_api_key;
        $lines = fn ($text) => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $text)), fn ($l) => $l !== ''));
        $data['broker_searches'] = array_slice($lines($data['broker_searches'] ?? ''), 0, 100);
        $data['lawyer_searches'] = array_slice($lines($data['lawyer_searches'] ?? ''), 0, 20);

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('findNow')->label('Find brokers and lawyers now')->icon('heroicon-o-magnifying-glass')->color('primary')
                ->disabled(fn () => ! $this->keySaved)->tooltip(fn () => $this->keySaved ? null : 'Save a search key first.')
                ->action(function () {
                    FindOutreachLeads::request();
                    Notification::make()->title('Started. The first search runs within 5 minutes.')->body('New firms show in Sales, Found brokers and lawyers. Invitations go out within the daily limit.')->success()->send();
                }),
            Action::make('test')->label('Test the search key')->icon('heroicon-o-signal')->color('gray')
                ->action(function (WebSearch $search) {
                    try {
                        $rows = $search->search('private island for sale', 3);
                        Notification::make()->title('The search works: '.count($rows).' result(s).')->success()->send();
                    } catch (Throwable $e) {
                        Notification::make()->title('The search did not work')->body($e->getMessage())->danger()->send();
                    }
                }),
        ];
    }

    /** The first time a key is saved, the first search starts within minutes instead of the next morning. */
    protected function afterSave(): void
    {
        if (! $this->keySaved && filled(app(OutreachSettings::class)->search_api_key)) {
            FindOutreachLeads::request();
            $this->keySaved = true;
            Notification::make()->title('Key saved. The first search runs within 5 minutes.')->success()->send();
        }
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Finding and writing')->description('Each morning the agent searches the web for island brokers and law firms that are not on the site yet, and reads their own website. It keeps only a business address the firm publishes on its own site, such as info@, never a personal or free mail address. Sites that ask robots not to visit are skipped, and so are onepropertee.com and mondinion.com. The daily limit ('.Outreach::cap().' emails) is set in System, AI agent settings, and is shared with broker invitations.')->schema([
                Toggle::make('finder_enabled')->label('Find new brokers and law firms'),
                Toggle::make('auto_send')->label('Send invitations automatically')
                    ->helperText('On: the agent sends each invitation itself, spread evenly over all 24 hours, within the daily limit. Off: each one waits in Sales, AI agent for you to send.'),
                TextInput::make('followup_days')->label('Days before the one follow-up')->numeric()->minValue(3)->maxValue(30)->required(),
            ])->columns(3),
            Section::make('List your island in two minutes')->description('Each invitation to a broker carries a private link to one short form. Islands sent with it wait in Islands as pending until you approve them.')->schema([
                Toggle::make('quick_listing_enabled')->label('Put the listing link in broker invitations'),
                Toggle::make('local_language')->label('Write invitations in the broker\'s language')->helperText('French, Spanish, German, Italian or Portuguese, judged from their web address. Read a few before leaving it on.'),
                Toggle::make('quick_listing_signin')->label('After a broker\'s first island, email them a link to set a password for their broker dashboard')
                    ->helperText('In the dashboard they see views, enquiries and saves for each listing, and can add more islands.'),
            ])->columns(2),
            Section::make('Search service')->description('Paste a key from one of these services. Each has a free allowance; past it, the service may charge you.')->schema([
                Select::make('search_provider')->label('Service')->options(WebSearch::PROVIDERS)->required(),
                TextInput::make('search_api_key')->label('API key')->password()->revealable(false)->maxLength(300)
                    ->helperText(fn () => $this->keySaved ? 'Saved. Leave empty to keep it.' : 'Not saved yet. Nothing is searched until you add one.'),
                TextInput::make('searches_per_run')->label('Searches each morning')->numeric()->minValue(1)->maxValue(20)->required(),
                TextInput::make('sites_per_run')->label('New websites read each morning')->numeric()->minValue(1)->maxValue(40)->required(),
            ])->columns(2),
            Section::make('What to search for')->description('One search per line. The agent uses a few each morning, in turn.')->schema([
                Textarea::make('broker_searches')->label('Searches for island brokers')->rows(8),
                Toggle::make('find_lawyers')->label('Also search for law firms')->helperText('Off: every round looks for island brokers and owners only.'),
                Textarea::make('lawyer_searches')->label('Searches for law firms')->rows(4)->helperText('{country} is replaced with each country that has islands on the site.'),
            ])->columns(2),
        ]);
    }
}
