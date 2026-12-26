<?php

namespace App\Filament\Pages;

use App\Settings\PanelSettings;
use BackedEnum;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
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
            Section::make('Listing translation')->schema([
                Toggle::make('ai_translate_listings')->label('Translate listing descriptions with AI')->helperText('A few each night, in Spanish, French, Chinese, Arabic and German, saved as drafts under Admin, Listing translations. Nothing shows until you approve it.'),
            ]),
            Section::make('Bringing buyers')->description('All of these send or post something. They start switched off.')->schema([
                Toggle::make('auto_first_reply')->label('Send a first reply to every enquiry')->helperText('A short receipt with the island link and the safety reminder, at most one a day to each address.'),
                Toggle::make('enquiry_telegram')->label('Telegram me every new enquiry')->helperText('Uses the Telegram bot and your own chat ID from Admin, Integrations (morning message must be on).'),
                Toggle::make('email_islands')->label('"Email me these islands" on saved and matched islands')->helperText('A visitor types an address and gets the list of islands they picked, nothing else.'),
                Toggle::make('follow_up_series')->label('Follow up on day 2, 7 and 30')->helperText('Only for buyers who tick the box after this is switched on; the box then says at most three emails.'),
                Toggle::make('weekly_newsletter_draft')->label('Prepare a weekly newsletter of new islands')->helperText('Saved as a draft in Newsletter campaigns every Monday. Nothing is sent until you send it.'),
                Toggle::make('referral_page')->label('Page for advisors and travel agents who send buyers (/refer)')->helperText('It says you share your commission on terms agreed in writing. Switch on only if you will.'),
                Toggle::make('daily_social_post')->label('Post one island a day')->helperText('Schedules one listing a day on the connected channels (Facebook, Instagram, Pinterest).'),
            ]),
            Section::make('Visitors and buyers')->schema([
                Toggle::make('buyer_guide_pdf')->label('Free buying guide (/buyer-guide)')->helperText('Visitors download a PDF guide after giving their email; the address joins the newsletter only after they confirm it.'),
                Toggle::make('exit_popup')->label('Island alerts pop-up when a guest is leaving an island page')->helperText('After the cookie choice; on phones when scrolling quickly back up,, at most once a month for each visitor.'),
                Toggle::make('verified_buyers_see_private')->label('Verified buyers see private listings')->helperText('Mark a buyer as verified under Users. They then see every private listing without its private link.'),
                Toggle::make('live_qa')->label('Monthly live Q&A page (/live-qa)')->live(),
                DateTimePicker::make('live_qa_on')->label('Next session (UTC)')->seconds(false)->visible(fn (Get $get) => $get('live_qa')),
                Textarea::make('live_qa_note')->label('Note shown on the page (topic, how to join)')->rows(2)->maxLength(500)->visible(fn (Get $get) => $get('live_qa')),
            ]),
            Section::make('Brokers and owners')->schema([
                Toggle::make('broker_reviews')->label('Ask buyers to review the broker after a closed deal')->helperText('Sent once when you mark an island sold. Reviews show on the host page only after you approve them under Sales, Broker reviews.'),
                Toggle::make('top_partner_badge')->label('Top partner badge')->helperText('Shown on hosts with at least 5 live islands, or at least 3 approved buyer reviews averaging 4.5 or more.'),
                Select::make('broker_report_days')->label('Views and enquiries email to brokers and owners')->options([7 => 'Every week', 30 => 'Every month'])->required(),
            ]),
            Section::make('Host plans')->schema([
                Toggle::make('free_plans')->label('Every plan is free for everyone')
                    ->helperText('No price is shown or asked for, there is no island limit and no plan ends. A featured plan still waits for you to switch it on, at no cost. The site earns only commission on closed deals. Prices you set under Plans are kept for later.'),
            ]),
            Section::make('Partner websites')->schema([
                Toggle::make('partner_sites')->label('Other websites can apply to show our islands, and the islands widget works')
                    ->helperText('The page /partners explains it and takes applications. You approve each website in System, Partner websites and API keys.'),
            ]),
            Section::make('Buyers')->schema([
                Toggle::make('abandoned_reminder')->label('Remind signed-in buyers who started an enquiry and did not send it')->helperText('One email, a day later, only if they agreed to buyer emails. Off until you switch it on.'),
                Toggle::make('lost_survey')->label('Ask buyers who did not buy one short question: why not')->helperText('Once per lost deal, and once for a quiet enquiry after about two months. Answers show under Sales, Why buyers did not buy.'),
                Toggle::make('deal_stage_emails')->label('Email the buyer when their deal moves to viewing, offer, contract or closed')->helperText('Plain updates with no prices or terms. Buyers can switch these off from the link in each email.'),
                Toggle::make('enquiry_similar')->label('Buyers can send one enquiry to up to 3 similar islands')->helperText('Each of those hosts gets the message by email.'),
                Toggle::make('intro_slip_auto')->label('Send the introduction slip to the broker by itself')->helperText('When a deal is opened. Otherwise use the button on the deal.'),
                Toggle::make('outcome_ask_broker')->label('Ask the broker whether it sold, after 30, 90 and 180 days'),
                Toggle::make('outcome_ask_buyer')->label('Ask the buyer the same'),
                Toggle::make('voice_notes')->label('Buyers can record a short voice note with an enquiry')->helperText('Kept private on the server. You play it from the enquiry in admin.'),
                Toggle::make('viewers_now')->label('Show how many people are looking at an island right now')->helperText('Real visitors in the last minute only, shown when there are at least 2.'),
                Toggle::make('chat_away')->label('Show an away line in the chat outside office hours')->live(),
                TextInput::make('office_start')->label('Office opens')->placeholder('09:00')->regex('/^\d{2}:\d{2}$/')->visible(fn (Get $get) => $get('chat_away')),
                TextInput::make('office_end')->label('Office closes')->placeholder('18:00')->regex('/^\d{2}:\d{2}$/')->visible(fn (Get $get) => $get('chat_away')),
                Select::make('office_timezone')->label('Office time zone')->options(fn () => array_combine(\DateTimeZone::listIdentifiers(), \DateTimeZone::listIdentifiers()))->searchable()->visible(fn (Get $get) => $get('chat_away')),
                Textarea::make('away_text')->label('Away message (leave empty for the standard one)')->rows(2)->maxLength(300)->visible(fn (Get $get) => $get('chat_away')),
            ]),
            Section::make('Brokers, growth and content')->schema([
                TextInput::make('how_to_list_video')->label('How-to-list video link (YouTube or Vimeo)')->url()->maxLength(300)->helperText('Shown on the page /how-to-list.'),
                Toggle::make('broker_invites')->label('Brokers can invite other brokers, and earn a "Brings partners" badge'),
                Toggle::make('price_suggestion')->label('Email brokers a price hint when a listing has had no enquiry for 90 days')->helperText('Uses the asking prices of similar live islands. Once per listing every 90 days.'),
                Toggle::make('ai_blog_drafts')->label('Every week the AI writes one news draft from the site\'s own figures')->helperText('Saved unpublished under Content, Pages. Nothing is published until you do it.'),
                Toggle::make('headline_test')->label('Test two home page headlines against each other')->live(),
                TextInput::make('headline_a')->label('Headline A')->maxLength(120)->visible(fn (Get $get) => $get('headline_test')),
                TextInput::make('headline_b')->label('Headline B')->maxLength(120)->visible(fn (Get $get) => $get('headline_test')),
            ]),
            Section::make('Site health')->schema([
                Toggle::make('error_alerts')->label('Email me when the site has an error')->helperText('Kind and page only, at most once an hour for each kind.'),
                Toggle::make('slow_monitor')->label('Record slow pages and slow database queries')->live()->helperText('See System, Slow pages. Kept for 14 days.'),
                TextInput::make('slow_ms')->label('A page counts as slow after (milliseconds)')->numeric()->minValue(300)->maxValue(30000)->visible(fn (Get $get) => $get('slow_monitor')),
                Toggle::make('security_check')->label('Weekly security check')->helperText('Results under System, Site checks, with the mail SPF, DKIM and DMARC check.'),
                TextInput::make('dkim_selector')->label('Mail DKIM selector')->maxLength(60)->helperText('Usually "default" on Hostinger.'),
            ]),
            Section::make('Partner firm area')->schema([
                Toggle::make('partner_profile_edit')->label('Firms can update their services, countries and languages')
                    ->helperText('Publishing in the directory still needs you. Their name, contact and fee note stay as you set them.'),
            ]),
        ]);
    }
}
