<?php

namespace App\Filament\Pages;

use App\Models\Island;
use App\Settings\SiteSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Artisan;

class ManageSite extends SettingsPage
{
    protected static string $settings = SiteSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Site settings';

    protected static ?string $title = 'Site settings';

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('rebuildPhotos')->label('Apply to existing photos')->requiresConfirmation()
                ->modalDescription('Rebuilds every listing photo with the saved size, quality and watermark. Save your changes first. It runs in the background and can take a while.')
                ->action(function () {
                    Artisan::queue('media-library:regenerate', ['--force' => true]);
                })->successNotificationTitle('Photos are being rebuilt'),
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Listing photos')->description('Use only your own photos, or photos you have written permission to use.')->schema([
                Select::make('photo_max_width')->label('Largest photo size')->options([1920 => 'HD (1920 px wide)', 3840 => '4K (3840 px wide, slower pages)'])->required(),
                TextInput::make('photo_quality')->label('Compression quality (60 to 90)')->numeric()->integer()->minValue(60)->maxValue(90)->required()->helperText('Lower makes smaller files.'),
                Toggle::make('watermark_enabled')->label('Put a watermark on listing photos'),
                TextInput::make('watermark_text')->label('Watermark text')->maxLength(40)->helperText('Empty uses the site name.'),
            ])->columns(2),
            Section::make('Email templates')->description('Ready emails offered under Admin, Mail. {name}, {company} and {sender} are filled in when sending.')->collapsed()->schema([
                Repeater::make('mail_templates')->hiddenLabel()->itemLabel(fn (array $state): ?string => $state['name'] ?? null)->collapsed()->addActionLabel('Add template')->schema([
                    TextInput::make('name')->required()->maxLength(80),
                    TextInput::make('subject')->required()->maxLength(200),
                    Textarea::make('body')->required()->rows(12)->maxLength(8000),
                    Toggle::make('with_islands')->label('Add the broker\'s island list under it'),
                    Select::make('use')->label('Also send automatically as')->options(['followup' => 'Follow-up (now drafted by the AI agent after 7 days, for you to send)', 'monthly' => 'Monthly availability check']),
                ]),
                Textarea::make('agreement_terms')->label('Commission agreement text')->rows(10)->required()->helperText('One point per line. {company}, {sale} and {rent} are filled in. Ask a lawyer to check it.'),
            ]),
            Section::make('Quick replies')->description('Short answers you can drop into any email.')->collapsed()->schema([
                Repeater::make('reply_snippets')->hiddenLabel()->itemLabel(fn (array $state): ?string => $state['name'] ?? null)->collapsed()->addActionLabel('Add reply')->schema([
                    TextInput::make('name')->required()->maxLength(60),
                    Textarea::make('text')->required()->rows(3)->maxLength(1000),
                ]),
            ]),
            Section::make('Island of the week')->description('Shown near the top of the home page. Leave empty to hide it.')->collapsed()->schema([
                Select::make('island_of_week')->label('Island')->searchable()->placeholder('None')
                    ->getSearchResultsUsing(fn (string $search) => Island::live()->where('title', 'like', "%{$search}%")->limit(20)->get()->mapWithKeys(fn (Island $i) => [$i->id => $i->getTranslation('title', 'en')])->all())
                    ->getOptionLabelUsing(fn ($value) => Island::find($value)?->getTranslation('title', 'en')),
            ]),
            Section::make('Call booking')->description('Times visitors can pick on the contact page, Monday to Saturday. Each time can be booked once.')->schema([
                TagsInput::make('booking_times')->placeholder('10:00'),
                Select::make('booking_timezone')->options(fn () => array_combine(timezone_identifiers_list(), timezone_identifiers_list()))->searchable()->required(),
            ])->columns(2),
            Section::make('Search engines')->description('Paste the code from the "HTML tag" option of each tool, then press Verify there.')->schema([
                TextInput::make('google_verification')->label('Google Search Console code')->maxLength(120)->regex('/^[A-Za-z0-9_-]+$/'),
                TextInput::make('bing_verification')->label('Bing Webmaster code')->maxLength(120)->regex('/^[A-Za-z0-9_-]+$/'),
            ])->columns(2),
            Section::make('Brand')->schema([
                TextInput::make('site_name')->required(),
                TextInput::make('logo')->helperText('Path or URL'),
                TextInput::make('favicon')->helperText('Path or URL'),
                TextInput::make('hero_video')->helperText('Optional MP4 URL for the home page hero (muted, looping)'),
                ColorPicker::make('color_navy'),
                ColorPicker::make('color_teal'),
                ColorPicker::make('color_sand'),
                ColorPicker::make('color_gold'),
            ])->columns(2),
            Section::make('Contact and social')->schema([
                TextInput::make('contact_email')->email(),
                TextInput::make('whatsapp')->label('WhatsApp'),
                TextInput::make('facebook')->url(),
                TextInput::make('instagram')->url(),
                TextInput::make('youtube')->label('YouTube')->url(),
                TextInput::make('analytics_id')->label('Analytics ID')->helperText('Google Analytics ID. Only loaded after a visitor accepts cookies.'),
                TextInput::make('plausible_domain')->label('Plausible domain')->helperText('Cookie-free alternative: your domain as registered at plausible.io. Loads without a consent banner because it stores nothing on the visitor\'s device.')->regex('/^[a-z0-9.-]+\.[a-z]{2,}$/i')->maxLength(120),
            ])->columns(2),
            Section::make('Currency')->schema([
                Select::make('default_currency')->options(['USD' => 'USD', 'EUR' => 'EUR', 'GBP' => 'GBP', 'PHP' => 'PHP', 'INR' => 'INR', 'AED' => 'AED', 'AUD' => 'AUD'])->required(),
                KeyValue::make('fx_rates')->label('FX rates')->keyLabel('Currency')->valueLabel('Units per 1 USD'),
            ]),
            Section::make('Home page and footer')->schema([
                TextInput::make('hero_title')->label('Home headline')->maxLength(80)->helperText('Leave empty for the standard headline in every language. Your own text shows as written in all languages.'),
                TextInput::make('hero_subtitle')->label('Text under the headline')->maxLength(160),
                TextInput::make('hero_image')->label('Hero picture (path or https URL)')->maxLength(255)->helperText('Empty uses the photo of a featured listing.'),
                TextInput::make('host_cta_title')->label('"Own an island" heading')->maxLength(80),
                Textarea::make('host_cta_text')->label('Text under it')->rows(2)->maxLength(240),
                TagsInput::make('home_sections')->helperText('Order of home page sections'),
                Textarea::make('footer_text'),
                Textarea::make('cookie_text'),
            ]),
        ]);
    }
}
