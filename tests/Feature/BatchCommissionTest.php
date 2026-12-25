<?php

use App\Models\Deal;
use App\Models\Island;
use App\Models\Task;
use App\Notifications\IntroductionSlip;
use App\Notifications\OurBuyerListingChanged;
use App\Notifications\OutcomeQuestion;
use App\Settings\PanelSettings;
use App\Support\CommissionForecast;
use App\Support\DealTimeline;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

beforeEach(fn () => Notification::fake());

function batchDeal(array $more = []): Deal
{
    $island = Island::factory()->create(['status' => 'live', 'listing_type' => 'sale']);

    return Deal::create($more + ['island_id' => $island->id, 'host_id' => $island->host_id, 'buyer_name' => 'Ann Buyer', 'buyer_email' => 'ann@example.com', 'stage' => 'viewing', 'currency' => 'USD']);
}

it('sends nothing by itself while the switches are off', function () {
    $deal = batchDeal();
    $deal->forceFill(['introduced_at' => now()->subDays(40)])->save();
    $this->artisan('deals:ask-outcome')->assertSuccessful();

    Notification::assertSentOnDemandTimes(IntroductionSlip::class, 0);
    Notification::assertSentOnDemandTimes(OutcomeQuestion::class, 0);
});

it('sends one introduction slip, then asks once per round, and takes the answer from a signed link', function () {
    $panels = app(PanelSettings::class);
    $panels->intro_slip_auto = $panels->outcome_ask_broker = $panels->outcome_ask_buyer = true;
    $panels->save();

    $deal = batchDeal();
    Notification::assertSentOnDemandTimes(IntroductionSlip::class, 1);

    $this->travel(31)->days();
    $this->artisan('deals:ask-outcome');
    $this->artisan('deals:ask-outcome');
    Notification::assertSentOnDemandTimes(OutcomeQuestion::class, 2);

    $url = URL::temporarySignedRoute('deal.outcome', now()->addDay(), ['deal' => $deal->id, 'who' => 'broker']);
    $this->get($url)->assertOk()->assertSee('Where does it stand?');
    expect($deal->fresh()->broker_answer)->toBeNull();
    $this->post($url, ['answer' => 'sold'])->assertRedirect();
    expect($deal->fresh()->broker_answer)->toBe('sold')->and(Task::where('deal_id', $deal->id)->where('title', 'like', '%says deal%')->count())->toBe(1);
    $this->get(route('deal.outcome', ['deal' => $deal->id, 'who' => 'broker']))->assertForbidden();
});

it('flags our buyers when the listing is sold, and records the deal for the PDF', function () {
    $deal = batchDeal();
    $deal->island->update(['status' => 'sold']);

    Notification::assertSentOnDemandTimes(OurBuyerListingChanged::class, 1);
    expect(Task::where('deal_id', $deal->id)->where('title', 'like', 'Listing is now sold%')->count())->toBe(1)
        ->and(DealTimeline::events($deal->fresh())->pluck('what')->implode('|'))->toContain('Deal opened')
        ->and(DealTimeline::pdf($deal->fresh()))->toStartWith('%PDF');
});

it('shows received, waiting and stuck commission', function () {
    batchDeal(['stage' => 'closed', 'sale_value' => 1000000, 'commission_percent' => 5, 'paid_on' => today()]);
    batchDeal(['stage' => 'closed', 'sale_value' => 200000, 'commission_percent' => 5]);
    batchDeal();
    $this->travel(31)->days();

    expect(CommissionForecast::summary())->toMatchArray(['received' => 50000.0, 'waiting' => 10000.0, 'stuck' => 1]);
});
