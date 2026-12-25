<?php

use App\Actions\Plans\PlanLimits;
use App\Models\Host;
use App\Models\Island;
use App\Models\Plan;
use App\Models\PlanRequest;
use App\Notifications\PlanActivated;
use App\Notifications\PlanRequested;
use App\Settings\PanelSettings;
use App\Settings\SiteSettings;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

function freeHost(): Host
{
    $host = Host::factory()->create(['status' => 'approved']);
    $host->user->assignRole('host');

    return $host;
}

function pricedPlan(array $attrs = []): Plan
{
    return Plan::create($attrs + ['name' => 'Pro', 'slug' => 'pro', 'price' => 99, 'currency' => 'USD', 'period_days' => 365, 'max_islands' => 10, 'featured' => false, 'is_active' => true, 'sort' => 1]);
}

it('starts with every plan free: no island limit, no price shown, nothing ends', function () {
    expect(app(PanelSettings::class)->free_plans)->toBeTrue();
    $host = freeHost();
    Island::factory()->count(5)->create(['host_id' => $host->id, 'status' => 'draft']);
    $limits = app(PlanLimits::class);

    expect($limits->limit($host))->toBeNull()->and($limits->remaining($host))->toBeNull();
    $limits->assertCanAdd($host, 200);
    $this->actingAs($host->user)->post(route('host.islands.create'))->assertRedirect()->assertSessionHasNoErrors();

    pricedPlan(['featured' => true]);
    $this->get(route('plans'))->assertOk()->assertSee('Listing is free for every owner and broker')->assertDontSee('USD 99.00')->assertSee('Unlimited islands');
    $this->actingAs($host->user)->get(route('host.plan'))->assertOk()->assertSee('Every plan is free')->assertDontSee('USD 99.00')->assertDontSee('invoice');
});

it('switches a host to a plan without the featured spot at once, with no invoice and no end date', function () {
    Notification::fake();
    $host = freeHost();
    $pro = pricedPlan();

    $this->actingAs($host->user)->post(route('host.plan.request'), ['plan_id' => $pro->id])->assertRedirect()->assertSessionHas('status', fn ($m) => str_contains($m, 'free of charge'));

    $host->refresh();
    expect($host->plan_id)->toBe($pro->id)->and($host->plan_ends_at)->toBeNull()->and(PlanRequest::first()->status)->toBe('activated');
    Notification::assertSentTo($host->user, PlanActivated::class);
    Notification::assertNothingSentTo(new AnonymousNotifiable, PlanRequested::class);
});

it('sends a featured plan to the team to switch on free, and the email asks for no invoice', function () {
    Notification::fake();
    $site = app(SiteSettings::class);
    $site->contact_email = 'team@example.com';
    $site->save();
    $host = freeHost();
    $featured = pricedPlan(['name' => 'Featured', 'slug' => 'featured', 'featured' => true]);

    $this->actingAs($host->user)->post(route('host.plan.request'), ['plan_id' => $featured->id]);

    expect(PlanRequest::first()->status)->toBe('pending')->and($host->fresh()->plan_id)->toBeNull();
    Notification::assertSentOnDemand(PlanRequested::class, function ($n) {
        $text = (string) $n->toMail(new AnonymousNotifiable)->render();

        return str_contains($text, 'there is no invoice') && ! str_contains($text, 'USD');
    });
    $this->actingAs($host->user)->get(route('host.plan'))->assertSee('free of charge');
});

it('keeps plans running while free, and the expiry command ends nothing', function () {
    $host = freeHost();
    $pro = pricedPlan();
    $host->forceFill(['plan_id' => $pro->id, 'plan' => 'pro', 'plan_ends_at' => now()->subDay()])->save();

    $this->artisan('plans:expire')->expectsOutputToContain('no plan ends')->assertSuccessful();
    expect($host->fresh()->plan_id)->toBe($pro->id)->and(app(PlanLimits::class)->planFor($host->fresh())->id)->toBe($pro->id);
});
