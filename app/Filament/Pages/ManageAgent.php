<?php

namespace App\Filament\Pages;

use App\Filament\Resources\AiProviders\AiProviderResource;
use App\Settings\AgentSettings;
use App\Support\Agent\AgentBrain;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/** One screen for every switch of the AI agent. Nothing here sends anything: each email and message still waits for a person. */
class ManageAgent extends SettingsPage
{
    protected static string $settings = AgentSettings::class;

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?string $navigationLabel = 'AI agent settings';

    protected static ?string $title = 'AI agent settings';

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false;
    }

    public function form(Schema $schema): Schema
    {
        $ready = app(AgentBrain::class)->configured();

        return $schema->components([
            Section::make('Agent')->description($ready ? 'An AI provider is set up.' : 'No AI provider is set up yet: add one under System, AI providers ('.AiProviderResource::getUrl().'). Until then the agent writes nothing.')->schema([
                Toggle::make('enabled')->label('Agent on')->helperText('Writes reply drafts for new emails and enquiries, and hands offers, money, contracts and visits to you. Every reply waits for you to send it.'),
                TextInput::make('alert_email')->label('Send "needs you" alerts to')->email()->maxLength(160)->helperText('Empty uses the contact address in Site settings.'),
                Toggle::make('handoff_on_judgement')->label('Hand over when a real person is needed')
                    ->helperText('Besides money, offers, contracts and visits, the agent stops and hands the conversation to you when it judges that a practical person should take over.'),
                TextInput::make('batch')->label('Messages drafted per run (every 5 minutes)')->numeric()->integer()->minValue(1)->maxValue(50)->required()
                    ->helperText('Free AI services allow few requests a day; keep this low on a free plan.'),
            ])->columns(2),
            Section::make('Hot buyer alerts')->description('An email to the address above, the moment a serious buyer writes, asks for a call, books a viewing or reaches the offer stage, so you can phone them straight away. With the Gmail app on your phone it arrives as a notification.')->schema([
                Toggle::make('hot_buyer_alerts')->label('Send hot buyer alerts'),
                TextInput::make('hot_buyer_min_score')->label('How serious an enquiry must be')->numeric()->integer()->minValue(1)->maxValue(8)->required()
                    ->helperText('Points: signed in 2, phone number 1, a detailed message 1, words about visiting, price, title or finance 1, an offer 2, dates 1. 3 means a visitor who left a phone number and wrote in detail about price, title or a visit. Offers, call-backs and viewings always alert.'),
            ])->columns(2),
            Section::make('Chat box on the site')->description('Its answers show straight away, so it only gives listing facts and general steps, and hands everything else to you.')->schema([
                Toggle::make('chat_enabled')->label('Show the chat box'),
                TextInput::make('chat_max_messages')->label('Most visitor messages in one chat')->numeric()->integer()->minValue(2)->maxValue(50)->required(),
                TextInput::make('chat_daily_limit')->label('Most messages per visitor per day')->numeric()->integer()->minValue(5)->maxValue(200)->required(),
            ])->columns(3),
            Section::make('Public questions and answers')->description('Visitors ask on an island page or on the questions page. Hosts and the agent may answer; you decide what is shown.')->schema([
                Toggle::make('qa_needs_approval')->label('Answers wait for my approval before they are shown'),
            ]),
            Section::make('Helpers')->description('Each one only writes drafts, tasks or notes for you. Nothing is sent without you.')->schema([
                Toggle::make('spam_filter')->label('Hold spam and scam messages')->helperText('Mail and messages that look like scams, SEO offers or payment tricks get no draft and are marked as spam.'),
                Toggle::make('learn_from_edits')->label('Learn from my edits')->helperText('When you change a draft before sending it, the agent copies your tone and choices in later drafts.'),
                Toggle::make('match_buyers')->label('Tell buyers about new islands that fit')->helperText('Drafts a short note to buyers who asked for follow-ups when a new island fits what they asked about.'),
                Toggle::make('quiet_followup')->label('One follow-up for quiet buyers'),
                Toggle::make('quiet_followup_auto')->label('Send that follow-up by itself')->helperText('A short, friendly note in the same email thread, once per deal. Off: it waits under AI agent for you to send.'),
                TextInput::make('quiet_after_days')->label('Days of silence before that follow-up')->numeric()->integer()->minValue(3)->maxValue(60)->required(),
                Toggle::make('viewing_booking')->label('Buyers can ask for a viewing in their deal chat')->helperText('You confirm every visit yourself.'),
                Toggle::make('viewing_on_island_page')->label('Buyers can book a video call or a visit on each island page')->helperText('It lands under Sales, Call-back requests and on their deal. Nothing is confirmed until you call them.'),
                Toggle::make('sold_alternatives')->label('When an island sells, tell waiting buyers about similar ones')->helperText('Once, only to people who saved it with price alerts on or asked for a follow-up. Sent by itself.'),
                Toggle::make('daily_summary')->label('Morning summary email to me'),
                Toggle::make('ai_down_alert')->label('Email me when the AI services are running out'),
                Toggle::make('photo_alt')->label('Describe island photos for search and screen readers')->helperText('Up to 20 a day. Needs an AI model that can see pictures.'),
                Toggle::make('faq_ideas')->label('Weekly FAQ ideas from chat questions'),
                Toggle::make('monthly_newsletter')->label('Draft a monthly newsletter of new islands')->helperText('It waits in Newsletter campaigns for you to send.'),
            ])->columns(2),
            Section::make('Outreach to brokers, owners and lawyers')->description('Drafts invitations each morning. You send each one from AI agent; anyone who says no is never written to again.')->schema([
                Toggle::make('outreach_enabled')->label('Draft invitations'),
                TextInput::make('outreach_per_day')->label('Most invitations and follow-ups sent per day')->numeric()->integer()->minValue(1)->maxValue(100)->required(),
            ])->columns(2),
        ]);
    }
}
