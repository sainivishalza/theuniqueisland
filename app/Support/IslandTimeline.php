<?php

namespace App\Support;

use App\Models\Deal;
use App\Models\Enquiry;
use App\Models\Island;
use App\Models\IslandPriceChange;
use App\Models\PriceProposal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Activity;

class IslandTimeline
{
    /** @return Collection<int, array{at: Carbon, what: string}> newest first, 100 at most */
    public static function for(Island $island): Collection
    {
        $events = collect([['at' => $island->created_at, 'what' => 'Listing created']]);
        if ($island->published_at) {
            $events->push(['at' => $island->published_at, 'what' => 'Published']);
        }
        foreach (Activity::where('subject_type', $island->getMorphClass())->where('subject_id', $island->id)->with('causer')->latest()->limit(50)->get() as $a) {
            $changes = collect($a->attribute_changes['attributes'] ?? $a->properties['attributes'] ?? [])->map(fn ($v, $k) => $k.' = '.(is_scalar($v) ? (is_bool($v) ? ($v ? 'yes' : 'no') : $v) : '...'))->implode(', ');
            $events->push(['at' => $a->created_at, 'what' => trim(($a->causer?->name ?? 'System').' '.$a->description.' '.$changes)]);
        }
        foreach (IslandPriceChange::where('island_id', $island->id)->latest()->limit(30)->get() as $p) {
            $events->push(['at' => $p->created_at, 'what' => 'Price changed from '.number_format((float) $p->old_price).' to '.number_format((float) $p->new_price)]);
        }
        foreach (PriceProposal::where('island_id', $island->id)->get() as $p) {
            $events->push(['at' => $p->created_at, 'what' => 'Broker proposed '.$p->currency.' '.number_format((float) $p->new_price).' ('.$p->status.')']);
        }
        foreach (Enquiry::where('island_id', $island->id)->latest()->limit(30)->get() as $e) {
            $events->push(['at' => $e->created_at, 'what' => 'Enquiry from '.$e->name.' ('.$e->type.')']);
        }
        foreach (Deal::where('island_id', $island->id)->get() as $d) {
            $events->push(['at' => $d->created_at, 'what' => 'Deal with '.$d->buyer_name.': '.(Deal::STAGES[$d->stage] ?? $d->stage)]);
        }

        return $events->filter(fn ($e) => $e['at'])->sortByDesc('at')->take(100)->values();
    }
}
