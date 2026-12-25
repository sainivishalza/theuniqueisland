<?php

namespace App\Filament\Widgets;

use App\Models\Enquiry;
use App\Settings\PanelSettings;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Cache;

/** Where the last 30 days' enquiries came from (ad or newsletter tags, or the site that linked here), and the headline test's results. Admins only. */
class LeadSourcesWidget extends Widget
{
    protected static ?int $sort = 4;

    protected string $view = 'filament.widgets.lead-sources';

    public static function canView(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $enquiries = Enquiry::where('created_at', '>=', now()->subDays(30))->where('status', '!=', 'flagged')->get(['utm_source', 'utm_medium', 'referrer_host', 'ref', 'headline_variant']);
        $sources = $enquiries->map(fn (Enquiry $e) => $e->utm_source ? $e->utm_source.($e->utm_medium ? ' / '.$e->utm_medium : '') : ($e->referrer_host ?: ($e->ref ? 'link: '.$e->ref : 'Direct or unknown')))->countBy()->sortDesc()->take(10);
        $panels = app(PanelSettings::class);
        $test = $panels->headline_test ? collect(['a' => $panels->headline_a, 'b' => $panels->headline_b])->map(fn ($text, $v) => [
            'text' => $text, 'views' => (int) Cache::get('headline-views-'.$v, 0), 'enquiries' => $enquiries->where('headline_variant', $v)->count(),
        ]) : null;

        return ['sources' => $sources, 'total' => $enquiries->count(), 'test' => $test];
    }
}
