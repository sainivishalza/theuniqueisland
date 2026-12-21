<?php

namespace App\Filament\Resources\NewsletterCampaigns\Pages;

use App\Actions\Newsletter\SendNewsletter;
use App\Filament\Resources\NewsletterCampaigns\NewsletterCampaignResource;
use App\Models\Island;
use App\Models\IslandPriceChange;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSubscriber;
use App\Settings\SiteSettings;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListNewsletterCampaigns extends ListRecords
{
    protected static string $resource = NewsletterCampaignResource::class;

    protected function getHeaderActions(): array
    {
        $fields = fn () => [
            TextInput::make('subject')->required()->maxLength(150),
            Textarea::make('body')->label('Message (Markdown)')->required()->rows(10)->helperText('Use **bold**, [links](https://example.com) and - bullet lists. An unsubscribe link is added automatically.'),
            Toggle::make('include_new')->label('Add this week\'s new listings at the end')->default(true),
        ];

        $compose = fn (array $data) => $data['body'].(($data['include_new'] ?? false) ? "\n\n".app(SendNewsletter::class)->newListings() : '');

        return [
            Action::make('draft')->label('Draft from new listings')->icon('heroicon-o-sparkles')->color('gray')
                ->modalDescription('Makes a draft with the islands published in the last 14 days, the island of the week and recent price drops. Nothing is sent: open the draft, edit it and send it yourself.')->requiresConfirmation()
                ->action(function () {
                    $site = app(SiteSettings::class);
                    $line = fn (Island $i) => '- '.$i->getTranslation('title', 'en').' ('.($i->country?->name).'): '.route('islands.show', $i->slug);
                    $week = $site->island_of_week ? Island::live()->find($site->island_of_week) : null;
                    $new = Island::live()->with('country')->where('published_at', '>=', now()->subDays(14))->latest('published_at')->limit(8)->get();
                    $drops = IslandPriceChange::with('island.country')->where('created_at', '>=', now()->subDays(14))->whereColumn('new_price', '<', 'old_price')->limit(5)->get()->filter(fn ($c) => $c->island?->status === 'live');
                    $body = "Hello,\n\n".($week ? "Island of the week:\n".$line($week)."\n\n" : '')
                        .($new->isNotEmpty() ? "New on the site:\n".$new->map($line)->implode("\n")."\n\n" : '')
                        .($drops->isNotEmpty() ? "Lower prices:\n".$drops->map(fn ($c) => $line($c->island).' now '.number_format((float) $c->new_price))->implode("\n")."\n\n" : '')
                        ."Never pay a deposit before the title has been checked by your own lawyer.\n\nThe Unique Island";
                    $campaign = NewsletterCampaign::create(['subject' => 'New islands this fortnight', 'body' => $body, 'sent_by' => auth()->id()]);
                    Notification::make()->title('Draft created')->success()->send();

                    return redirect(NewsletterCampaignResource::getUrl('index'));
                }),
            Action::make('test')->label('Send me a test')->icon('heroicon-o-beaker')->color('gray')->schema($fields)
                ->action(function (array $data) use ($compose) {
                    app(SendNewsletter::class)->test($data['subject'], $compose($data), auth()->user()->email);
                    Notification::make()->title('Test sent to '.auth()->user()->email)->success()->send();
                }),
            Action::make('send')->label('Send to all subscribers')->icon('heroicon-o-paper-airplane')->schema($fields)->requiresConfirmation()
                ->modalDescription(fn () => 'This emails every confirmed subscriber ('.NewsletterSubscriber::whereNotNull('confirmed_at')->whereNull('unsubscribed_at')->count().' people). It cannot be undone. Send yourself a test first.')
                ->action(function (array $data) use ($compose) {
                    $campaign = app(SendNewsletter::class)($data['subject'], $compose($data), auth()->user());
                    Notification::make()->title("Queued for {$campaign->recipients_count} subscribers")->success()->send();
                }),
        ];
    }
}
