<?php

namespace App\Support;

use App\Models\Deal;

/**
 * What the open deals could earn in commission, weighted by how far each deal has gone, and what closed deals earned this year.
 * Each deal counts its own price and commission when set, otherwise the island's asking price and the broker's agreed percent.
 * Amounts are turned into US dollars with the site's exchange rates, so different currencies add up.
 */
class CommissionForecast
{
    /** Rough chance that a deal at this stage closes. */
    public const CHANCE = ['lead' => 0.05, 'viewing' => 0.15, 'offer' => 0.4, 'contract' => 0.8];

    /** @return array{received: float, waiting: float, stuck: int, expected: float, possible: float, earned: float, deals: int, by_stage: array<string, array{count: int, possible: float, expected: float}>} */
    public static function summary(): array
    {
        $byStage = array_fill_keys(array_keys(self::CHANCE), ['count' => 0, 'possible' => 0.0, 'expected' => 0.0]);
        $deals = Deal::whereIn('stage', array_keys(self::CHANCE))->with(['island:id,sale_price,sale_currency', 'host:id,commission_percent'])->get();
        foreach ($deals as $deal) {
            $amount = self::commission($deal);
            $byStage[$deal->stage]['count']++;
            $byStage[$deal->stage]['possible'] += $amount;
            $byStage[$deal->stage]['expected'] += $amount * self::CHANCE[$deal->stage];
        }
        $earned = Deal::where('stage', 'closed')->whereNotNull('commission_amount')->where('updated_at', '>=', now()->startOfYear())->get(['commission_amount', 'currency'])
            ->sum(fn (Deal $deal) => Currency::convert((float) $deal->commission_amount, $deal->currency ?: 'USD', 'USD'));

        $usd = fn ($deals) => (float) $deals->sum(fn (Deal $deal) => Currency::convert((float) $deal->commission_amount, $deal->currency ?: 'USD', 'USD'));
        $closed = Deal::where('stage', 'closed')->whereNotNull('commission_amount')->get(['commission_amount', 'currency', 'paid_on']);

        return [
            'received' => $usd($closed->whereNotNull('paid_on')),
            'waiting' => $usd($closed->whereNull('paid_on')),
            'stuck' => Deal::whereIn('stage', array_keys(self::CHANCE))->where('updated_at', '<', now()->subDays(30))->count(),
            'expected' => array_sum(array_column($byStage, 'expected')),
            'possible' => array_sum(array_column($byStage, 'possible')),
            'earned' => (float) $earned,
            'deals' => $deals->count(),
            'by_stage' => $byStage,
        ];
    }

    /** One deal's commission in US dollars, or 0 when neither the deal nor the listing has a price and a percent. */
    public static function commission(Deal $deal): float
    {
        $price = $deal->sale_value !== null ? (float) $deal->sale_value : (float) ($deal->island?->sale_price ?? 0);
        $currency = $deal->sale_value !== null ? ($deal->currency ?: 'USD') : ($deal->island?->sale_currency ?: 'USD');
        $percent = $deal->commission_percent !== null ? (float) $deal->commission_percent : (float) ($deal->host?->commission_percent ?? 0);

        return $price > 0 && $percent > 0 ? Currency::convert($price * $percent / 100, $currency, 'USD') : 0.0;
    }
}
