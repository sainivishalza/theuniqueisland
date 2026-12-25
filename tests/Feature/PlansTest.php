<?php

use App\Actions\Plans\ActivatePlan;
use App\Actions\Plans\PlanLimitReached;
use App\Actions\Plans\PlanLimits;
use App\Filament\Resources\Hosts\Pages\ListHosts;
use App\Filament\Resources\PlanRequests\Pages\ListPlanRequests;
use App\Filament\Resources\PlanRequests\PlanRequestResource;
use App\Filament\Resources\Plans\Pages\ManagePlans;
use App\Filament\Resources\Plans\PlanResource;
use App\Models\Host;
use App\Models\Island;
use App\Models\Plan;
use App\Models\PlanRequest;
use App\Models\User;
use App\Notifications\PlanActivated;
use App\Notifications\PlanEnding;
use App\Notifications\PlanRequested;
use App\Settings\PanelSettings;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    // These tests cover paid plans, which only apply once the "every plan is free" switch is off. FreePlansTest covers the free mode.
    $settings = app(PanelSettings::class);
    $settings->free_plans = false;
    $settings->save();
});

function planHost(): Host
{
    $host = Host::factory()->create(['status' => 'approved']);
    $host->user->assignRole('host');

    return $host;
}

function paidPlan(array $attrs = []): Plan
{
    return Plan::create($attrs + ['name' => 'Pro', 'slug' => 'pro', 'price' => 99, 'currency' => 'USD', 'period_days' => 365, 'max_islands' => 10, 'featured' => true, 'is_active' => true, 'sort' => 1]);
}

function adminUser(): User
{
    return tap(User::factory()->create(), fn ($u) => $u->assignRole('admin'));
}

// ---------- the default plan and limits ----------

it('starts every host on a free plan with an island limit, and the free plan cannot be deleted', function () {
    $free = Plan::default();
    expect($free->slug)->toBe('free')->and($free->is_default)->toBeTrue()->and($free->max_islands)->toBe(3);

    $host = planHost();
    expect(app(PlanLimits::class)->planFor($host)->id)->toBe($free->id)->and(app(PlanLimits::class)->limit($host))->toBe(3);

    $this->actingAs(adminUser());
    expect(Gate::allows('delete', $free))->toBeFalse()->and(Gate::allows('delete', paidPlan()))->toBeTrue();
});

it('stops a host adding islands beyond the plan, counting only islands that still count', function () {
    $host = planHost();
    Island::factory()->count(2)->create(['host_id' => $host->id, 'status' => 'live']);
    Island::factory()->create(['host_id' => $host->id, 'status' => 'sold']);      // does not count
    Island::factory()->create(['host_id' => $host->id, 'status' => 'rejected']);  // does not count
    $limits = app(PlanLimits::class);

    expect($limits->used($host))->toBe(2)->and($limits->remaining($host))->toBe(1);
    $limits->assertCanAdd($host);
    expect(fn () => $limits->assertCanAdd($host, 2))->toThrow(PlanLimitReached::class, 'allows 3 islands');

    $this->actingAs($host->user)->post(route('host.islands.create'))->assertRedirect(); // third one fits
    $this->actingAs($host->user)->post(route('host.islands.create'))->assertRedirect(route('host.plan'))->assertSessionHasErrors('plan');
    expect($host->islands()->count())->toBe(5);
});

it('applies the same limit in the host API and the file import', function () {
    $host = planHost();
    Island::factory()->count(3)->create(['host_id' => $host->id, 'status' => 'draft']);
    $headers = ['Authorization' => 'Bearer '.$host->user->createToken('t')->plainTextToken];

    $this->postJson('/api/v1/host/islands', ['title' => 'One too many', 'listing_type' => 'sale', 'country_code' => 'PH'], $headers)->assertForbidden()->assertJsonPath('error.message', fn ($m) => str_contains($m, 'allows 3 islands'));

    $csv = "title,country_code,listing_type,region,lat,lng,area_ha,island_type,ownership_type,sale_price,sale_currency,rent_price_night,rent_currency,description,source_url\n"
        .'"Coral Key",PH,sale,Palawan,10.5123,119.2051,12.5,ocean,torrens_title,450000,USD,,,"A quiet key with a reef.",'."\n";
    $this->actingAs($host->user)->post(route('host.import.store'), ['file' => UploadedFile::fake()->createWithContent('i.csv', $csv)])->assertSessionHasErrors('file');
    expect(Island::where('host_id', $host->id)->count())->toBe(3);
    $this->actingAs($host->user)->post(route('host.import.store'), ['file' => UploadedFile::fake()->createWithContent('i.csv', $csv), 'check_only' => '1'])->assertOk(); // checking is always allowed
});

it('lets a bigger or unlimited plan lift the limit, and falls back to the default when it has ended', function () {
    $host = planHost();
    Island::factory()->count(3)->create(['host_id' => $host->id, 'status' => 'draft']);
    $limits = app(PlanLimits::class);
    $pro = paidPlan();

    app(ActivatePlan::class)($host, $pro);
    expect($limits->limit($host->fresh()))->toBe(10)->and($limits->remaining($host->fresh()))->toBe(7);

    $unlimited = paidPlan(['name' => 'Unlimited', 'slug' => 'unlimited', 'max_islands' => null]);
    app(ActivatePlan::class)($host->fresh(), $unlimited);
    expect($limits->limit($host->fresh()))->toBeNull()->and($limits->remaining($host->fresh()))->toBeNull();
    $limits->assertCanAdd($host->fresh(), 500);

    $host->fresh()->forceFill(['plan_ends_at' => now()->subDay()])->save();
    expect($limits->planFor($host->fresh())->is_default)->toBeTrue()->and($limits->limit($host->fresh()))->toBe(3);
});

// ---------- requesting and activating ----------

it('lets a host request a plan, once at a time, and tells the team without taking any payment', function () {
    Notification::fake();
    $host = planHost();
    $pro = paidPlan();
    $inactive = paidPlan(['name' => 'Old', 'slug' => 'old', 'is_active' => false]);

    $this->actingAs($host->user)->get(route('host.plan'))->assertOk()->assertSee('Pro')->assertSee('USD 99.00')->assertSee('No payment is taken on this site')->assertDontSee('Old');
    $this->actingAs($host->user)->post(route('host.plan.request'), ['plan_id' => $pro->id, 'note' => 'Please invoice my company.'])->assertRedirect()->assertSessionHas('status');

    expect(PlanRequest::count())->toBe(1)->and(PlanRequest::first()->status)->toBe('pending');
    Notification::assertSentOnDemand(PlanRequested::class);
    $this->actingAs($host->user)->get(route('host.plan'))->assertSeeText('You asked for the Pro plan');

    $bigger = paidPlan(['name' => 'Max', 'slug' => 'max', 'price' => 199]);
    $this->actingAs($host->user)->post(route('host.plan.request'), ['plan_id' => $bigger->id]);
    expect(PlanRequest::count())->toBe(1)->and(PlanRequest::first()->plan_id)->toBe($bigger->id); // the open request was changed, not duplicated

    $this->actingAs($host->user)->post(route('host.plan.request'), ['plan_id' => $inactive->id])->assertSessionHasErrors('plan');
    $this->actingAs($host->user)->post(route('host.plan.request'), ['plan_id' => Plan::default()->id])->assertSessionHasErrors('plan');
    $this->actingAs($host->user)->post(route('host.plan.request'), ['plan_id' => 9999])->assertSessionHasErrors('plan_id');
});

it('lets an admin activate a requested plan: end date from the plan, host emailed, request closed', function () {
    Notification::fake();
    $host = planHost();
    $pro = paidPlan(['period_days' => 365]);
    $request = PlanRequest::create(['host_id' => $host->id, 'plan_id' => $pro->id]);

    Livewire::actingAs(adminUser())->test(ListPlanRequests::class)->assertCanSeeTableRecords([$request])->callTableAction('activate', $request, ['ends_on' => null]);

    $host->refresh();
    expect($host->plan_id)->toBe($pro->id)->and($host->plan)->toBe('pro')->and($request->fresh()->status)->toBe('activated')->and($request->fresh()->handled_at)->not->toBeNull();
    expect($host->plan_ends_at->isSameDay(now()->addDays(365)))->toBeTrue();
    Notification::assertSentTo($host->user, PlanActivated::class, fn ($n) => str_contains((string) $n->toMail($host->user)->render(), 'Featured badge'));
});

it('lets an admin pick a custom end date, decline a request, and set a plan straight from the hosts list', function () {
    Notification::fake();
    $host = planHost();
    $pro = paidPlan();
    $request = PlanRequest::create(['host_id' => $host->id, 'plan_id' => $pro->id]);
    $admin = adminUser();

    Livewire::actingAs($admin)->test(ListPlanRequests::class)->callTableAction('decline', $request);
    expect($request->fresh()->status)->toBe('declined')->and($host->fresh()->plan_id)->toBeNull();

    Livewire::actingAs($admin)->test(ListHosts::class)->callTableAction('set_plan', $host, ['plan_id' => $pro->id, 'ends_on' => now()->addDays(30)->toDateString()]);
    expect($host->fresh()->plan_id)->toBe($pro->id)->and($host->fresh()->plan_ends_at->isSameDay(now()->addDays(30)))->toBeTrue();
});

it('lets admins change plans from the panel, and keeps moderators out', function () {
    $mod = tap(User::factory()->create(), fn ($u) => $u->assignRole('moderator'));
    $this->actingAs($mod);
    expect(PlanResource::canViewAny())->toBeFalse()->and(PlanRequestResource::canViewAny())->toBeFalse();
    auth()->logout();

    $admin = adminUser();
    Livewire::actingAs($admin)->test(ManagePlans::class)->assertOk()
        ->callAction('create', ['name' => 'Gold', 'slug' => 'gold', 'price' => 49.5, 'currency' => 'USD', 'period_days' => 30, 'max_islands' => 5, 'featured' => true, 'is_active' => true, 'sort' => 2])->assertHasNoFormErrors();
    $gold = Plan::where('slug', 'gold')->firstOrFail();
    expect((float) $gold->price)->toBe(49.5)->and($gold->featured)->toBeTrue();

    $this->get(route('plans'))->assertOk()->assertSee('Gold')->assertSee('USD 49.50')->assertSee('Up to 5 islands')->assertSee('Free');
    $gold->update(['price' => 59, 'max_islands' => null]);
    $this->get(route('plans'))->assertSee('USD 59.00')->assertSee('Unlimited islands'); // changes show straight away
    $gold->update(['is_active' => false]);
    $this->get(route('plans'))->assertDontSee('Gold');
});

// ---------- featured placement ----------

it('shows islands of featured-plan hosts first with a badge, until the plan ends', function () {
    $featuredHost = planHost();
    $plainHost = planHost();
    app(ActivatePlan::class)($featuredHost, paidPlan(['featured' => true]));
    $plain = Island::factory()->create(['host_id' => $plainHost->id, 'status' => 'live', 'title' => ['en' => 'Plain Cay'], 'published_at' => now(), 'is_featured' => false]);
    $paid = Island::factory()->create(['host_id' => $featuredHost->id, 'status' => 'live', 'title' => ['en' => 'Paid Cay'], 'published_at' => now()->subDays(30), 'is_featured' => false]);

    $this->get('/islands')->assertSeeInOrder(['Paid Cay', 'Plain Cay'])->assertSee('>Featured<', false);

    $featuredHost->fresh()->forceFill(['plan_ends_at' => now()->subHour()])->save();
    $this->get('/islands')->assertSeeInOrder(['Plain Cay', 'Paid Cay'])->assertDontSee('>Featured<', false);

    expect(Island::featuredAnyWay()->count())->toBe(0);
    app(ActivatePlan::class)($featuredHost->fresh(), Plan::where('slug', 'pro')->first());
    expect(Island::featuredAnyWay()->pluck('id')->all())->toBe([$paid->id]);
});

it('does not feature islands for a plan without the featured switch', function () {
    $host = planHost();
    app(ActivatePlan::class)($host, paidPlan(['featured' => false]));
    Island::factory()->create(['host_id' => $host->id, 'status' => 'live', 'is_featured' => false, 'title' => ['en' => 'Quiet Cay']]);

    $this->get('/islands')->assertSee('Quiet Cay')->assertDontSee('>Featured<', false);
});

// ---------- expiry ----------

it('warns a week before a plan ends, then moves the host back to the default plan', function () {
    Notification::fake();
    $host = planHost();
    $pro = paidPlan();
    app(ActivatePlan::class)($host, $pro, now()->addDays(5));

    $this->artisan('plans:expire')->expectsOutputToContain('Warned: 1, ended: 0')->assertSuccessful();
    Notification::assertSentTo($host->user, PlanEnding::class, fn ($n) => ! $n->ended);
    $this->artisan('plans:expire')->expectsOutputToContain('Warned: 0, ended: 0'); // once

    $this->travel(6)->days();
    $this->artisan('plans:expire')->expectsOutputToContain('Warned: 0, ended: 1');
    Notification::assertSentTo($host->user, PlanEnding::class, fn ($n) => $n->ended);
    expect($host->fresh()->plan_id)->toBe(Plan::default()->id)->and($host->fresh()->plan_ends_at)->toBeNull();

    // A plan that never ends is left alone.
    app(ActivatePlan::class)($host->fresh(), paidPlan(['slug' => 'forever', 'name' => 'Forever', 'period_days' => 0]));
    $this->artisan('plans:expire')->expectsOutputToContain('Warned: 0, ended: 0');
    expect($host->fresh()->plan_ends_at)->toBeNull();
});

it('shows the plan name on the dashboard and keeps live listings online when a plan ends', function () {
    $host = planHost();
    $island = Island::factory()->create(['host_id' => $host->id, 'status' => 'live']);
    app(ActivatePlan::class)($host, paidPlan());

    $this->actingAs($host->user)->get(route('host.dashboard'))->assertSee('Pro plan');
    $host->fresh()->forceFill(['plan_ends_at' => now()->subDay()])->save();
    $this->artisan('plans:expire')->assertSuccessful();

    expect($island->fresh()->status)->toBe('live');
    $this->actingAs($host->user->fresh())->get(route('host.dashboard'))->assertSee('Free plan'); // a fresh user: the old one has the old plan cached
});
