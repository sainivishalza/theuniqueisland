<?php

namespace App\Support;

use App\Filament\Resources\Deals\DealResource;
use App\Filament\Resources\Hosts\HostResource;
use App\Filament\Resources\OutreachLeads\OutreachLeadResource;
use App\Filament\Resources\ValuationRequests\ValuationRequestResource;
use App\Models\Deal;
use App\Models\Host;
use App\Models\OutreachLead;
use App\Models\ValuationRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Who else to get back to today, beside the buyers to call: deals gone quiet, brokers and firms who answered, and owners who asked what their island is worth. */
class ContactToday
{
    /** @return Collection<int, array{name: string, why: string, at: Carbon, link: string}> */
    public static function list(): Collection
    {
        $rows = collect();
        foreach (Deal::whereIn('stage', ['viewing', 'offer', 'contract'])->where('updated_at', '<=', now()->subDays(7))->with('island')->orderBy('updated_at')->limit(10)->get() as $deal) {
            $rows->push(['name' => (string) $deal->buyer_name, 'why' => 'Deal at '.Deal::STAGES[$deal->stage].' with no change for '.$deal->updated_at->diffInDays().' days'.($deal->island ? ' ('.$deal->island->getTranslation('title', 'en').')' : ''),
                'at' => $deal->updated_at, 'link' => DealResource::getUrl('index', ['search' => (string) $deal->buyer_name])]);
        }
        foreach (Host::where('permission_status', 'replied')->orderBy('updated_at')->limit(10)->get() as $host) {
            $rows->push(['name' => $host->display_name, 'why' => 'Broker answered the invitation', 'at' => $host->updated_at, 'link' => HostResource::getUrl('index', ['search' => $host->display_name])]);
        }
        foreach (OutreachLead::whereIn('status', ['replied', 'interested'])->orderBy('updated_at')->limit(10)->get() as $lead) {
            $rows->push(['name' => $lead->name, 'why' => ($lead->kind === 'lawyer' ? 'Law firm' : 'Broker').' '.($lead->status === 'interested' ? 'is interested' : 'replied'), 'at' => $lead->updated_at, 'link' => OutreachLeadResource::getUrl('index', ['search' => $lead->name])]);
        }
        foreach (ValuationRequest::where('status', 'new')->oldest()->limit(10)->get() as $request) {
            $rows->push(['name' => $request->name, 'why' => 'Owner asked what their island is worth', 'at' => $request->created_at, 'link' => ValuationRequestResource::getUrl('index')]);
        }

        return $rows->sortBy('at')->values();
    }
}
