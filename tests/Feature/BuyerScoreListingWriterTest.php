<?php

use App\Actions\Agent\WriteListing;
use App\Actions\Mail\BrokerMail;
use App\Filament\Resources\Deals\Pages\ManageDeals;
use App\Filament\Resources\Islands\Pages\ListIslands;
use App\Models\Deal;
use App\Models\Enquiry;
use App\Models\Host;
use App\Models\Island;
use App\Models\Task;
use App\Models\User;
use App\Support\Agent\AgentAnswer;
use App\Support\Agent\AgentBrain;
use App\Support\Agent\AgentUnavailable;
use App\Support\Agent\ListingNotWritten;
use App\Support\BuyerScore;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/** Stands in for the AI when writing listings. */
class FakeListingBrain implements AgentBrain
{
    /** @var array<int, string> */
    public array $prompts = [];

    public function __construct(public ?AgentAnswer $next = null, public bool $ready = true) {}

    public function configured(): bool
    {
        return $this->ready;
    }

    public function answer(string $system, array $messages): AgentAnswer
    {
        $this->prompts[] = $messages[0]['content'];

        return $this->next ?? throw new AgentUnavailable('none');
    }
}

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('super_admin');
});

it('scores a buyer only from their own words and their checklist', function () {
    $score = new BuyerScore;

    $ready = $score->forText('We are cash buyers with proof of funds, budget up to USD 3m, and hope to buy within 3 months.');
    expect($ready['score'])->toBe(7)->and(BuyerScore::label($ready['score']))->toBe('Hot')
        ->and(array_keys($ready['signals']))->toBe(['funds', 'budget', 'timeline'])->and($ready['signals']['budget'])->toContain('USD 3m');

    // Our own text quoted in their reply never counts as theirs.
    $quoted = $score->forText("Thanks, I'll think about it.\n\nOn Mon, 4 Jan 2027, The Unique Island wrote:\n> Do you have proof of funds and a budget of USD 2m?");
    expect($quoted['score'])->toBe(0)->and(BuyerScore::label($quoted['score']))->toBe('Cold');
    expect($score->forText('> proof of funds ready')['score'])->toBe(0);

    $ticked = $score->forText('Looking at mortgage options.', ['funds' => true, 'lawyer' => true]);
    expect($ticked['score'])->toBe(5)->and($ticked['signals'])->toHaveKeys(['financing', 'funds', 'lawyer'])->and(BuyerScore::label(5))->toBe('Warm');
});

it('counts what the buyer ticked on their deal page, in the form the deal saves it', function () {
    $deal = Deal::create(['buyer_name' => 'Ana', 'buyer_email' => 'ana@example.test', 'checklist' => ['funds', 'visit']]);

    app(BuyerScore::class)->refresh($deal);

    expect($deal->fresh()->buyer_score)->toBe(4)->and($deal->fresh()->buyer_signals)->toHaveKeys(['funds', 'visit']);
});

it('scores open deals every hour so the most serious buyers sort first in admin', function () {
    $island = Island::factory()->create();
    $hot = Deal::fromEnquiry(Enquiry::factory()->create(['island_id' => $island->id, 'email' => 'cash@example.test', 'message' => 'Cash purchase, budget USD 2m, ready to buy.']));
    $cold = Deal::create(['buyer_name' => 'Sam', 'buyer_email' => 'sam@example.test']);
    app(BrokerMail::class)->receive('<s@x>', 'Sam@Example.test', 'Sam', 'Hi', 'Just curious, what is it like there?', now());
    $closed = Deal::create(['buyer_name' => 'Old', 'buyer_email' => 'old@example.test', 'stage' => 'closed']);

    $this->artisan('buyers:score')->assertSuccessful();

    expect($hot->fresh()->buyer_score)->toBe(7)->and($cold->fresh()->buyer_score)->toBe(0)->and($closed->fresh()->buyer_score)->toBeNull()
        ->and($hot->fresh()->buyer_signals['funds'])->toContain('Cash purchase');
    Livewire::actingAs($this->admin)->test(ManageDeals::class)->assertCanSeeTableRecords([$hot->fresh(), $cold->fresh()], inOrder: true)->assertSee('Hot (7)');
});

it('writes a draft listing in every language from the broker\'s details only, and publishes nothing', function () {
    $host = Host::factory()->create();
    $details = 'Coral Cay in Palawan, 12.5 hectares, freehold, asking USD 2,500,000. 3 bedrooms, sleeps 6. Write to owner@private.test';
    $brain = new FakeListingBrain(new AgentAnswer('Coral Cay is a 12.5 hectare island in Palawan with 3 bedrooms for up to 6 guests.', 'general', false, data: [
        'title' => 'Coral Cay', 'tagline' => 'A quiet island in Palawan',
        'facts' => ['area_ha' => 12.5, 'sale_price' => 2500000, 'sale_currency' => 'USD', 'ownership_type' => 'freehold', 'region' => 'Palawan', 'bedrooms' => 3, 'max_guests' => 6, 'rent_price_night' => 900, 'nearest_airport' => 'Busuanga'],
        'translations' => ['es' => ['title' => 'Coral Cay', 'tagline' => 'Una isla tranquila en Palawan', 'description' => 'Coral Cay es una isla de 12.5 hectáreas con 3 dormitorios.'], 'fr' => ['title' => 'Coral Cay', 'description' => 'Une île de 40 hectares.']],
        'missing' => ['fresh water', 'boat access'],
    ]));
    app()->instance(AgentBrain::class, $brain);

    $island = app(WriteListing::class)($host, 'PH', 'sale', $details);

    expect($island->status)->toBe('draft')->and($island->host_id)->toBe($host->id)->and($island->getTranslation('title', 'en'))->toBe('Coral Cay')
        ->and($island->getTranslation('description', 'es'))->toContain('12.5 hectáreas')
        ->and(array_keys($island->getTranslations('description')))->toBe(['en', 'es'])
        ->and((float) $island->area_ha)->toBe(12.5)->and((float) $island->sale_price)->toBe(2500000.0)->and($island->ownership_type)->toBe('freehold')
        ->and($island->bedrooms)->toBe(3)->and($island->region)->toBe('Palawan')
        ->and($island->rent_price_night)->toBeNull()->and($island->nearest_airport)->toBeNull()
        ->and(Task::sole()->title)->toContain('Coral Cay')->toContain('fresh water')
        ->and($brain->prompts[0])->not->toContain('owner@private.test');
});

it('saves nothing when the AI adds a number the broker never gave, or when no AI is set up', function () {
    $host = Host::factory()->create();
    app()->instance(AgentBrain::class, new FakeListingBrain(new AgentAnswer('A 40 hectare island just 10 minutes from the airport.', 'general', false, data: ['title' => 'Big Cay'])));
    expect(fn () => app(WriteListing::class)($host, 'PH', 'sale', 'Big Cay, Palawan, for sale.'))->toThrow(ListingNotWritten::class, 'not in the broker');

    app()->instance(AgentBrain::class, new FakeListingBrain(ready: false));
    Livewire::actingAs($this->admin)->test(ListIslands::class)
        ->callAction('writeListing', ['host_id' => $host->id, 'country_code' => 'PH', 'listing_type' => 'sale', 'details' => 'Big Cay, Palawan.'])
        ->assertNotified('No listing written');
    expect(Island::count())->toBe(0)->and(Task::count())->toBe(0);
});
