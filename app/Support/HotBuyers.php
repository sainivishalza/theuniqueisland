<?php

namespace App\Support;

use App\Actions\Alerts\HotBuyerAlert;
use App\Models\CallbackRequest;
use App\Models\Deal;
use App\Models\Enquiry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The buyers to phone first, from three places: serious enquiries, call-backs and viewings that wait, and deals with a ready buyer.
 * Interface: `list(limit = 10) -> Collection<array{kind, name, phone, email, what, at, heat, link}>`, hottest first, then newest.
 * Heat is only for sorting: the enquiry lead score, 6 for someone who asked to be called, and the buyer score plus the stage for a deal.
 */
class HotBuyers
{
    public const DAYS = 14;

    /** @return Collection<int, array{kind: string, name: string, phone: ?string, email: ?string, what: string, at: Carbon, heat: int, link: string}> */
    public static function list(int $limit = 10): Collection
    {
        $since = now()->subDays(self::DAYS);
        $score = app(LeadScore::class);
        $min = (int) config('agent.hot_buyer_min_score', 3);
        $rows = collect();

        Enquiry::with('island')->where('created_at', '>=', $since)->whereIn('type', ['buy', 'rent', 'offer'])->where('status', '!=', 'flagged')
            ->whereDoesntHave('deal')->latest('id')->limit(200)->get()
            ->each(function (Enquiry $e) use ($rows, $score, $min) {
                $points = $score->score($e) + ($e->type === 'offer' ? 3 : 0);
                if ($points >= $min) {
                    $rows->push(['kind' => $e->type === 'offer' ? 'Offer' : 'Enquiry', 'name' => $e->name, 'phone' => $e->phone, 'email' => $e->email,
                        'what' => trim(($e->type === 'offer' ? 'Offer '.$e->offer_currency.' '.number_format((float) $e->offer_amount).' on ' : 'About ').$e->island?->getTranslation('title', 'en')),
                        'at' => $e->created_at, 'heat' => $points, 'link' => url('/admin/enquiries')]);
                }
            });

        CallbackRequest::with('island')->where('status', 'new')->where('created_at', '>=', $since)->whereIn('topic', HotBuyerAlert::CALL_TOPICS)->latest('id')->limit(100)->get()
            ->each(fn (CallbackRequest $c) => $rows->push(['kind' => $c->island_id ? 'Viewing' : 'Call-back', 'name' => $c->name, 'phone' => $c->phone, 'email' => $c->email,
                'what' => ($c->island ? ($c->topic === 'trip' ? 'Visit to ' : 'Video call about ').$c->island->getTranslation('title', 'en') : (CallbackRequest::TOPICS[$c->topic] ?? $c->topic)).($c->preferred_time ? ' · '.$c->preferred_time : ''),
                'at' => $c->created_at, 'heat' => 6, 'link' => url('/admin/callback-requests')]));

        Deal::with(['island', 'enquiry'])->whereIn('stage', ['lead', 'viewing', 'offer', 'contract'])->where('buyer_score', '>=', BuyerScore::WARM)->orderByDesc('buyer_score')->limit(50)->get()
            ->each(fn (Deal $d) => $rows->push(['kind' => 'Deal', 'name' => (string) $d->buyer_name, 'phone' => $d->enquiry?->phone, 'email' => $d->buyer_email,
                'what' => (Deal::STAGES[$d->stage] ?? $d->stage).' · '.$d->island?->getTranslation('title', 'en').' · buyer score '.$d->buyer_score,
                'at' => $d->updated_at, 'heat' => (int) $d->buyer_score + Deal::stageRank($d->stage), 'link' => url('/admin/deals/'.$d->id.'/edit')]));

        return $rows->sortBy([['heat', 'desc'], fn ($a, $b) => $b['at'] <=> $a['at']])->take($limit)->values();
    }
}
