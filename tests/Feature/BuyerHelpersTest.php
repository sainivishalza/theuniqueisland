<?php

use App\Actions\Deals\DraftCaseStudy;
use App\Jobs\NotifySoldIslandAlternatives;
use App\Models\CountryGuide;
use App\Models\Deal;
use App\Models\Enquiry;
use App\Models\Island;
use App\Models\Page;
use App\Models\Provider;
use App\Models\User;
use App\Notifications\IslandSoldAlternatives;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    $this->island = Island::factory()->create(['status' => 'live', 'country_code' => 'PH', 'region' => 'Palawan', 'area_ha' => 12.5, 'title' => ['en' => 'Coral Key'], 'listing_type' => 'sale', 'sale_price' => 450000, 'sale_currency' => 'USD', 'published_at' => now()->subDays(40), 'is_demo' => false]);
});

it('tells people waiting on a sold island about up to three similar ones, once, and only if they asked for such emails', function () {
    Notification::fake();
    $near = Island::factory()->create(['status' => 'live', 'country_code' => 'PH', 'title' => ['en' => 'Reef Cay'], 'listing_type' => 'sale', 'sale_price' => 500000, 'sale_currency' => 'USD', 'published_at' => now(), 'is_demo' => false]);
    Island::factory()->create(['status' => 'live', 'country_code' => 'PH', 'title' => ['en' => 'Huge Atoll'], 'listing_type' => 'sale', 'sale_price' => 9000000, 'sale_currency' => 'USD', 'published_at' => now(), 'is_demo' => false]);
    $saver = User::factory()->create(['price_alerts' => true]);
    $quiet = User::factory()->create(['price_alerts' => false]);
    $saver->favourites()->attach($this->island->id);
    $quiet->favourites()->attach($this->island->id);
    Enquiry::create(['island_id' => $this->island->id, 'type' => 'buy', 'name' => 'Ana', 'email' => 'ana@example.test', 'message' => 'Still for sale?', 'follow_up_consent' => true, 'status' => 'new']);
    Enquiry::create(['island_id' => $this->island->id, 'type' => 'buy', 'name' => 'Bo', 'email' => 'bo@example.test', 'message' => 'Still for sale?', 'follow_up_consent' => false, 'status' => 'new']);
    Enquiry::create(['island_id' => $this->island->id, 'type' => 'buy', 'name' => 'Buyer', 'email' => 'winner@example.test', 'message' => 'Still for sale?', 'follow_up_consent' => true, 'status' => 'new']);
    Deal::create(['island_id' => $this->island->id, 'buyer_name' => 'Winner', 'buyer_email' => 'Winner@example.test', 'stage' => 'closed', 'currency' => 'USD']);

    expect(NotifySoldIslandAlternatives::similar($this->island)->pluck('id')->all())->toBe([$near->id]);
    $this->island->update(['status' => 'sold']);

    Notification::assertSentTo($saver, IslandSoldAlternatives::class, fn ($n) => str_contains((string) $n->toMail($saver)->render(), 'Reef Cay') && ! str_contains((string) $n->toMail($saver)->render(), 'Huge Atoll'));
    Notification::assertNotSentTo($quiet, IslandSoldAlternatives::class);
    Notification::assertSentOnDemand(IslandSoldAlternatives::class, fn ($n, $c, $notifiable) => $notifiable->routes['mail'] === 'ana@example.test');
    Notification::assertSentOnDemandTimes(IslandSoldAlternatives::class, 1); // not Bo (no consent), not the buyer
});

it('drafts an unpublished case study after a sale, with facts only and no names or price', function () {
    Enquiry::create(['island_id' => $this->island->id, 'type' => 'buy', 'name' => 'Ana Secret', 'email' => 'ana@example.test', 'message' => 'Interested', 'status' => 'new', 'ref' => 'partner-acme-1x2y']);
    $deal = Deal::create(['island_id' => $this->island->id, 'enquiry_id' => Enquiry::first()->id, 'buyer_name' => 'Ana Secret', 'buyer_email' => 'ana@example.test', 'stage' => 'closed', 'currency' => 'USD', 'sale_value' => 430000]);

    $page = app(DraftCaseStudy::class)($deal);
    expect($page->is_published)->toBeFalse()->and($page->kind)->toBe('news')->and($page->slug)->toBe('sold-'.$this->island->slug);
    $text = json_encode($page->blocks);
    expect($text)->toContain('Palawan')->toContain('12.5 hectares')->toContain('40 days')->toContain('get the seller')->not->toContain('Ana Secret')->not->toContain('430');
    expect(app(DraftCaseStudy::class)($deal))->toBeNull(); // one per island
});

it('fills the cost calculator from an approved country guide, and links country guides and safe paying from the checklist', function () {
    $firm = Provider::create(['name' => 'Manila Law', 'kind' => 'lawyer', 'country_code' => 'PH', 'contact' => 'office@manila-law.example', 'is_published' => true, 'services' => ['property', 'financing']]);
    expect($firm->serviceList())->toContain('financing');
    CountryGuide::create(['country_code' => 'PH', 'foreign_ownership' => 'Foreigners hold through a company.', 'legal_fee_percent' => 1.5, 'transfer_tax_percent' => 6, 'cost_note' => 'Seller usually pays capital gains tax.', 'checked_by_provider_id' => $firm->id, 'checked_on' => now()->subDays(3), 'status' => 'approved', 'approved_at' => now()]);
    CountryGuide::create(['country_code' => 'FJ', 'foreign_ownership' => 'Draft', 'transfer_tax_percent' => 9, 'status' => 'draft']);

    $this->get(route('cost-calculator', ['country' => 'ph', 'price' => 100000]))->assertOk()->assertSee('legal: 1.5', false)->assertSee('tax: 6', false)->assertSee('Manila Law')->assertSee('Seller usually pays');
    $this->get(route('cost-calculator', ['country' => 'FJ']))->assertOk()->assertSee('legal: 0', false)->assertDontSee('Typical fees in'); // a draft guide fills nothing
    $this->get(route('cost-calculator'))->assertSee('Start from the typical costs in')->assertSee('Philippines');

    $this->get(route('due-diligence', ['island' => $this->island->slug]))->assertOk()->assertSee(route('buying-guides.show', 'ph'), false)->assertSee('How to pay safely for an island');
    $this->get(route('guides.show', 'how-to-pay-safely'))->assertOk()->assertSee('escrow');
    expect(Page::where('slug', 'how-to-pay-safely')->value('is_published'))->toBeTrue();
});

it('offers the site in Russian', function () {
    expect(config('app.supported_locales'))->toContain('ru');
    $this->get('/?lang=ru')->assertOk()->assertSee('Русский')->assertSee('lang="ru"', false);
    $this->get(route('islands.show', $this->island->slug).'?lang=ru')->assertOk()->assertSee(__('See this island before you decide', [], 'ru'));
});
