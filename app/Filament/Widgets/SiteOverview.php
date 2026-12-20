<?php

namespace App\Filament\Widgets;

use App\Models\Deal;
use App\Models\Enquiry;
use App\Models\Host;
use App\Models\Island;
use App\Models\MailMessage;
use App\Models\NewsletterSubscriber;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** The numbers an admin wants first thing: what is live, what is waiting for them, and what visitors are doing. */
class SiteOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'Today';

    protected function getStats(): array
    {
        $pending = Island::where('status', 'pending')->count();
        $applications = Host::where('status', 'pending')->count();

        return [
            Stat::make('Live listings', Island::where('status', 'live')->count())->description(Island::where('status', 'draft')->count().' drafts'),
            Stat::make('Waiting for review', $pending)->description($pending ? 'Open Islands, filter Status = Pending' : 'All caught up')->color($pending ? 'warning' : 'success'),
            Stat::make('Host applications', $applications)->description($applications ? 'Open Hosts to approve or reject' : 'None waiting')->color($applications ? 'warning' : 'success'),
            Stat::make('Enquiries, last 7 days', Enquiry::where('created_at', '>=', now()->subDays(7))->count())->description(Enquiry::where('status', 'new')->count().' still marked new'),
            Stat::make('Unread mail', MailMessage::where('direction', 'in')->whereNull('read_at')->count())->description('Open Mail'),
            Stat::make('Brokers to answer', Host::where('permission_status', 'replied')->count())->description(Host::where('permission_status', 'agreed')->count().' agreed, '.Host::where('permission_status', 'sent')->count().' waiting'),
            Stat::make('Open deals', Deal::whereNotIn('stage', ['closed', 'lost'])->count())->description('Open Deals'),
            Stat::make('Newsletter subscribers', NewsletterSubscriber::whereNotNull('confirmed_at')->whereNull('unsubscribed_at')->count())->description('Confirmed addresses only'),
        ];
    }
}
