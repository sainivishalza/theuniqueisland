<?php

namespace App\Console\Commands;

use App\Models\Enquiry;
use App\Models\Island;
use App\Settings\SiteSettings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/** Last month's traffic from the site's own counter of island page views. Visitor and source detail lives in Google Analytics. */
class MonthlyReport extends Command
{
    protected $signature = 'report:monthly';

    protected $description = "Email last month's most viewed islands and enquiries";

    public function handle(SiteSettings $site): int
    {
        if (! $site->contact_email) {
            return self::SUCCESS;
        }
        $from = now()->subMonthNoOverflow()->startOfMonth();
        $to = $from->copy()->endOfMonth();
        $views = DB::table('island_view_days')->whereBetween('day', [$from->toDateString(), $to->toDateString()]);
        $top = (clone $views)->selectRaw('island_id, sum(views) as total')->groupBy('island_id')->orderByDesc('total')->limit(10)->pluck('total', 'island_id');
        $names = Island::whereIn('id', $top->keys())->get()->keyBy('id');
        $body = $from->format('F Y')."\n\nIsland page views: ".(int) (clone $views)->sum('views')."\nEnquiries: ".Enquiry::whereBetween('created_at', [$from, $to])->where('status', '!=', 'flagged')->count()
            ."\n\nMost viewed:\n".($top->map(fn ($total, $id) => '- '.($names[$id]?->getTranslation('title', 'en') ?? 'removed')." ({$total})")->implode("\n") ?: 'no views counted')
            ."\n\nWhere visitors came from is shown in Google Analytics.";
        Mail::raw($body, fn ($m) => $m->to($site->contact_email)->subject('Monthly report: '.$from->format('F Y')));
        $this->info('Sent.');

        return self::SUCCESS;
    }
}
