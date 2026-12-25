<?php

use App\Filament\Widgets\CallBuyersFirst;
use App\Models\AgentDraft;
use App\Models\CallbackRequest;
use App\Models\Deal;
use App\Models\Enquiry;
use App\Models\Host;
use App\Models\Island;
use App\Models\MailMessage;
use App\Models\Task;
use App\Models\User;
use App\Support\BuyerScore;
use App\Support\HotBuyers;
use App\Support\LeadScore;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    Mail::fake();
    Notification::fake();
    $this->island = Island::factory()->create(['status' => 'live', 'country_code' => 'PH', 'title' => ['en' => 'Coral Key'], 'listing_type' => 'sale', 'sale_price' => 450000, 'sale_currency' => 'USD', 'published_at' => now()]);
});

it('asks buyers for budget, timeline and how they pay, all optional, and counts the answers', function () {
    $this->get(route('islands.show', $this->island->slug))->assertSee('Help the owner answer faster (optional)')->assertSee('How would you pay?');

    $base = ['type' => 'buy', 'name' => 'Ana', 'email' => 'ana@example.test', 'message' => 'Hello, is it still for sale?'];
    $this->post(route('enquiries.store', $this->island->slug), $base)->assertSessionHasNoErrors();
    $this->post(route('enquiries.store', $this->island->slug), $base + ['budget_band' => '250k-1m', 'buyer_timeline' => '3m', 'funding' => 'cash'])->assertSessionHasNoErrors();
    $this->post(route('enquiries.store', $this->island->slug), $base + ['funding' => 'gold bars'])->assertSessionHasErrors('funding');

    [$plain, $answered] = Enquiry::orderBy('id')->get()->all();
    expect($answered->budget_band)->toBe('250k-1m')->and($answered->buyer_timeline)->toBe('3m')->and($answered->funding)->toBe('cash');
    expect(app(LeadScore::class)->score($answered) - app(LeadScore::class)->score($plain))->toBe(2);

    $deal = Deal::create(['island_id' => $this->island->id, 'enquiry_id' => $answered->id, 'buyer_name' => 'Ana', 'buyer_email' => 'ana@example.test', 'stage' => 'lead', 'currency' => 'USD']);
    app(BuyerScore::class)->refresh($deal);
    expect($deal->fresh()->buyer_score)->toBe(6)->and($deal->fresh()->buyer_signals)->toHaveKeys(['budget', 'timeline', 'funds'])
        ->and($deal->fresh()->buyer_signals['funds'])->toContain('not yet proven');
});

it('lists the buyers to call first on the admin dashboard, hottest at the top, with a call button', function () {
    Enquiry::create(['island_id' => $this->island->id, 'type' => 'buy', 'name' => 'Thin', 'email' => 't@example.test', 'message' => 'Is it available?', 'status' => 'new']);
    Enquiry::create(['island_id' => $this->island->id, 'type' => 'offer', 'name' => 'Sam Offer', 'email' => 's@example.test', 'phone' => '+1 555 0100', 'message' => 'I would like to make an offer.', 'offer_amount' => 400000, 'offer_currency' => 'USD', 'status' => 'new']);
    CallbackRequest::create(['name' => 'Lena Call', 'email' => 'l@example.test', 'phone' => '+63 917 000 0000', 'topic' => 'buying']);
    CallbackRequest::create(['name' => 'Host Asker', 'email' => 'h@example.test', 'phone' => '+63 917 000 0001', 'topic' => 'listing']);

    $names = HotBuyers::list()->pluck('name')->all();
    expect($names)->toContain('Sam Offer')->toContain('Lena Call')->not->toContain('Thin')->not->toContain('Host Asker');

    $admin = tap(User::factory()->create(), fn ($u) => $u->assignRole('admin'));
    Livewire::actingAs($admin)->test(CallBuyersFirst::class)->assertSee('Call these buyers first')->assertSee('Sam Offer')->assertSee('tel:+15550100', false);
    $mod = tap(User::factory()->create(), fn ($u) => $u->assignRole('moderator'));
    $this->actingAs($mod);
    expect(CallBuyersFirst::canView())->toBeFalse();
});

it('sends the one follow-up to a quiet buyer by itself, or keeps it as a draft when switched off', function () {
    config(['agent.enabled' => true]);
    Deal::create(['island_id' => $this->island->id, 'buyer_name' => 'Ana Lopez', 'buyer_email' => 'ana@buyer.test', 'stage' => 'lead', 'currency' => 'USD']);
    MailMessage::create(['direction' => 'out', 'email' => 'ana@buyer.test', 'subject' => 'Re: Coral Key', 'body' => 'Details attached.', 'sent_at' => now()->subDays(8)]);

    config(['agent.quiet_followup_auto' => false]);
    $this->artisan('agent:quiet-buyers')->assertSuccessful();
    expect(AgentDraft::where('source_type', 'quiet')->sole()->status)->toBe('draft');

    AgentDraft::query()->delete();
    config(['agent.quiet_followup_auto' => true]);
    $this->artisan('agent:quiet-buyers')->assertSuccessful();
    expect(AgentDraft::where('source_type', 'quiet')->sole()->status)->toBe('sent');
    $this->artisan('agent:quiet-buyers')->assertSuccessful();
    expect(AgentDraft::where('source_type', 'quiet')->count())->toBe(1); // never twice for the same deal
});

it('reminds the owner to get the commission agreement accepted when a deal reaches the offer stage', function () {
    $broker = Host::factory()->create(['status' => 'approved', 'is_broker' => true, 'agreement_accepted_at' => null]);
    $deal = Deal::create(['island_id' => $this->island->id, 'host_id' => $broker->id, 'buyer_name' => 'Ana', 'buyer_email' => 'ana@example.test', 'stage' => 'lead', 'currency' => 'USD']);
    expect($deal->needsAgreement())->toBeTrue();

    $deal->moveForwardTo('offer', 'test');
    $deal->moveForwardTo('contract', 'test');
    expect(Task::where('deal_id', $deal->id)->where('title', 'like', 'Get the commission agreement accepted%')->count())->toBe(1);

    $signed = Host::factory()->create(['status' => 'approved', 'is_broker' => true, 'agreement_accepted_at' => now()]);
    $other = Deal::create(['island_id' => $this->island->id, 'host_id' => $signed->id, 'buyer_name' => 'Bo', 'buyer_email' => 'bo@example.test', 'stage' => 'lead', 'currency' => 'USD']);
    $other->moveForwardTo('offer', 'test');
    expect($other->needsAgreement())->toBeFalse()->and(Task::where('deal_id', $other->id)->count())->toBe(0);
});
