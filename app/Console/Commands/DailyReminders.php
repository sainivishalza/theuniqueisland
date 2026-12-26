<?php

namespace App\Console\Commands;

use App\Actions\Islands\SearchIslands;
use App\Actions\Mail\BrokerMail;
use App\Models\BuyerAlert;
use App\Models\Enquiry;
use App\Models\Task;
use App\Settings\SiteSettings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/** New islands that match what a buyer asked for, and the tasks that are due today. */
class DailyReminders extends Command
{
    protected $signature = 'reminders:daily';

    protected $description = 'Send buyer matches and due tasks';

    public function handle(SearchIslands $search, BrokerMail $mail, SiteSettings $site): int
    {
        foreach (BuyerAlert::where('active', true)->get() as $alert) {
            $since = $alert->checked_at ?? $alert->created_at;
            $matches = $search->query(array_filter(['listing' => $alert->listing, 'country' => $alert->country_code, 'max_price' => $alert->max_price, 'min_ha' => $alert->min_ha, 'price_currency' => $alert->currency]))
                ->where('published_at', '>', $since)->limit(10)->get();
            if ($matches->isNotEmpty()) {
                $lines = $matches->map(fn ($i) => '- '.$i->getTranslation('title', 'en').': '.route('islands.show', $i->slug))->implode("\n");
                try {
                    // The buyer is written to only when staff recorded that they asked for it; otherwise staff get the list.
                    if ($alert->send_to_buyer) {
                        $mail->send($alert->email, 'New islands matching what you asked for', "Hello {$alert->name},\n\nThese new listings match your request:\n{$lines}\n\nReply to this email to stop these messages.\n\nThe Unique Island");
                    } elseif ($site->contact_email) {
                        Mail::raw("New listings match {$alert->name} ({$alert->email}):\n{$lines}", fn ($m) => $m->to($site->contact_email)->subject('Buyer match: '.$alert->name));
                    }
                } catch (\Throwable $e) {
                    report($e);

                    continue;
                }
            }
            $alert->update(['checked_at' => now()]);
        }

        // Buyers nobody has answered: told to the team every morning until the enquiry moves on.
        $waiting = Enquiry::with('island')->where('status', 'new')->where('type', '!=', 'report')->where('created_at', '<=', now()->subDay())->where('created_at', '>', now()->subDays(60))->orderBy('created_at')->limit(30)->get();
        if ($waiting->isNotEmpty() && $site->contact_email) {
            Mail::raw("Buyers still waiting for an answer:\n\n".$waiting->map(fn (Enquiry $e) => '- '.$e->created_at->format('j M').': '.$e->name.', '.$e->island?->getTranslation('title', 'en'))->implode("\n")."\n\n".url('/admin/enquiries'),
                fn ($m) => $m->to($site->contact_email)->subject($waiting->count().' buyer(s) waiting for an answer'));
        }

        $due = Task::whereNull('done_at')->whereDate('due_on', '<=', now())->orderBy('due_on')->limit(50)->get();
        if ($due->isNotEmpty() && $site->contact_email) {
            Mail::raw("Tasks due:\n\n".$due->map(fn (Task $t) => '- '.$t->due_on->format('j M').': '.$t->title)->implode("\n"), fn ($m) => $m->to($site->contact_email)->subject($due->count().' task(s) due'));
        }

        return self::SUCCESS;
    }
}
