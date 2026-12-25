<?php

namespace App\Console\Commands;

use App\Actions\Mail\BrokerMail;
use App\Models\Enquiry;
use App\Models\Host;
use App\Models\Island;
use App\Settings\PanelSettings;
use App\Support\PriceInsight;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Weekly, when switched on in System, Panels: brokers and owners who agreed to list with us hear about each listing that had no
 * enquiry in 90 days, with what similar islands ask per hectare. A suggestion only: the price is theirs to set. Once per listing per 90 days.
 */
class SuggestPrices extends Command
{
    protected $signature = 'brokers:price-suggestions';

    protected $description = 'Email brokers a price comparison for listings with no enquiry in 90 days';

    public function handle(PanelSettings $panels, BrokerMail $mail): int
    {
        if (! $panels->price_suggestion) {
            return self::SUCCESS;
        }
        $sent = 0;
        $quiet = Island::live()->where('is_demo', false)->whereNotNull('host_id')->where('sale_price', '>', 0)->where('published_at', '<=', now()->subDays(90))
            ->whereDoesntHave('enquiries', fn ($q) => $q->where('created_at', '>=', now()->subDays(90))->where('status', '!=', 'flagged'))
            ->with('host.user')->limit(40)->get();
        foreach ($quiet as $island) {
            $host = $island->host;
            $insight = PriceInsight::for($island);
            if (! $host instanceof Host || $host->permission_status !== 'agreed' || $host->email_bounced_at || ! $host->user?->email || ! $insight || ! Cache::add('price-suggestion.'.$island->id, true, now()->addDays(90))) {
                continue;
            }
            $title = (string) $island->getTranslation('title', 'en');
            try {
                $mail->send($host->user->email, 'Ideas for '.$title, 'Hello '.$host->user->name."\n\n".$title.' has had no enquiry on The Unique Island in the last 90 days. For comparison:'
                    ."\n\n".$insight."\n\nIf the asking price is open, a new price or new photos (aerial ones get the most interest) often bring buyers back. It is only a suggestion: the price is yours to set.\n\nYour page: ".$mail->link($host)."\n\nThe Unique Island");
                $sent++;
            } catch (\Throwable $e) {
                Cache::forget('price-suggestion.'.$island->id);
                report($e);
            }
        }
        $this->info($sent.' suggestion(s) sent.');

        return self::SUCCESS;
    }
}
