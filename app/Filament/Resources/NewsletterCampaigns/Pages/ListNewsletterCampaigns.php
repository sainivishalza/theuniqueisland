<?php

namespace App\Filament\Resources\NewsletterCampaigns\Pages;

use App\Actions\Newsletter\SendNewsletter;
use App\Filament\Resources\NewsletterCampaigns\NewsletterCampaignResource;
use App\Models\NewsletterSubscriber;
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
