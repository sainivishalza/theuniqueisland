<?php

use App\Actions\Mail\BrokerMail;
use App\Models\SlowRequest;
use App\Support\DescriptionTranslator;
use App\Support\HealthCheck;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('sitemap:generate')->daily();
Schedule::command('searches:alert')->dailyAt('08:00');
Schedule::command('enquiries:follow-up')->dailyAt('09:00');

// Backups: clean old ones, take a new one (database + uploads), then check health. Failures are emailed.
Schedule::command('backup:clean')->dailyAt('01:00');
Schedule::command('backup:run')->dailyAt('01:30');
Schedule::command('backup:monitor')->dailyAt('02:00');
Schedule::command('activitylog:clean')->weekly();

// One cron line (schedule:run every minute) also drains the queue: emails, notifications. Hostinger shared hosting has no daemons.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping(5)->runInBackground();
Schedule::command('islands:expire')->dailyAt('03:00');
Schedule::command('queue:failed-digest')->dailyAt('08:30');

// Proof that the cron job is alive: /health goes red when this stops for ten minutes.
Schedule::call(fn () => Cache::put(HealthCheck::HEARTBEAT_KEY, now()->timestamp, now()->addDay()))->everyMinute()->name('heartbeat');
Schedule::command('rates:update')->dailyAt('04:00');
Schedule::command('data:prune')->dailyAt('04:30');
Schedule::command('documents:remind')->dailyAt('09:00');
Schedule::command('calendar:sync')->hourly();
Schedule::command('enquiries:chase')->dailyAt('10:00');
Schedule::command('plans:expire')->dailyAt('09:30');
Schedule::command('mail:fetch')->everyFiveMinutes()->withoutOverlapping(10)->runInBackground();
Schedule::command('agent:run')->everyFiveMinutes()->withoutOverlapping(15)->runInBackground();
Schedule::command('agent:outreach')->dailyAt('08:15');
Schedule::command('outreach:find')->dailyAt('06:30')->withoutOverlapping(60);
Schedule::command('outreach:find --requested')->everyFiveMinutes()->withoutOverlapping(60)->runInBackground();
Schedule::command('outreach:send')->hourly()->withoutOverlapping(30);
Schedule::command('buyers:score')->hourly();
Schedule::command('social:daily')->dailyAt('10:30');
Schedule::command('social:publish')->everyFiveMinutes()->withoutOverlapping(10);
Schedule::command('agent:match-buyers')->hourly();
Schedule::command('agent:quiet-buyers')->dailyAt('03:30');
Schedule::command('faq:suggest')->weeklyOn(1, '05:00');
Schedule::command('deals:ask-outcome')->dailyAt('07:40');
Schedule::command('feeds:sync')->dailyAt('02:20');
Schedule::command('photos:alt')->dailyAt('02:50');
Schedule::command('summary:daily')->dailyAt('08:00')->timezone(config('agent.summary_timezone', 'Asia/Kolkata'));
Schedule::command('newsletter:draft-weekly')->weeklyOn(1, '06:15');
Schedule::command('newsletter:draft-monthly')->monthlyOn(1, '06:00');
Schedule::command('brokers:chase')->dailyAt('10:00');
Schedule::command('summary:weekly')->weeklyOn(1, '07:00');
Schedule::command('listings:translate')->dailyAt('05:30')->withoutOverlapping(30);
Schedule::call(fn () => DescriptionTranslator::fillMissing())->dailyAt('05:00')->name('translate-descriptions');
Schedule::call(fn () => app(BrokerMail::class)->sendDue())->everyMinute()->name('send-scheduled-mail')->withoutOverlapping(5);
Schedule::command('reminders:daily')->dailyAt('07:30');
Schedule::command('errors:daily')->dailyAt('06:30');
Schedule::command('backup:verify')->monthlyOn(1, '03:30');
Schedule::command('links:check')->weeklyOn(0, '05:30');
Schedule::command('report:monthly')->monthlyOn(1, '06:00');
Schedule::command('security:check')->weeklyOn(1, '04:30');
Schedule::command('buyers:follow-up')->dailyAt('10:00');
Schedule::command('brokers:price-suggestions')->weeklyOn(3, '09:00');
Schedule::command('whatsapp:broadcast')->weeklyOn(5, '11:00');
Schedule::command('blog:draft')->weeklyOn(2, '08:00');
Schedule::command('photos:check')->weeklyOn(6, '03:00');
Schedule::call(fn () => SlowRequest::where('created_at', '<', now()->subDays(14))->delete())->dailyAt('02:45')->name('slow-requests-prune');
