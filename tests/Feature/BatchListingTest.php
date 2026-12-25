<?php

use App\Actions\Hosts\SyncListingFeed;
use App\Actions\Outreach\DraftFromLink;
use App\Models\Enquiry;
use App\Models\Island;
use App\Models\OutreachLead;
use App\Models\Task;
use App\Support\Agent\AgentAnswer;
use App\Support\Agent\AgentBrain;
use App\Support\ListingGoal;
use Database\Seeders\CountrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed(CountrySeeder::class));

it('reads a broker feed: new islands wait for review, known ones take the new price and sold status', function () {
    $island = Island::factory()->create(['status' => 'live', 'listing_type' => 'sale', 'sale_price' => 100, 'external_ref' => 'A1']);
    $host = $island->host;
    $host->update(['permission_status' => 'agreed', 'permission_at' => now(), 'feed_url' => 'https://broker.example.test/feed.csv']);
    $csv = "ref,title,country_code,listing_type,region,area_ha,price,currency,status,description\n"
        ."A1,x,{$island->country_code},sale,,,250,USD,,\nA2,Coral Key,{$island->country_code},sale,North,3,500000,USD,,Small cay.\nA3,No Country,ZZ,sale,,,1,USD,,\n";
    Http::fake(['broker.example.test/*' => Http::response($csv)]);

    expect(app(SyncListingFeed::class)($host->fresh()))->toBe(['created' => 1, 'updated' => 1, 'skipped' => 1])
        ->and((float) $island->fresh()->sale_price)->toBe(250.0)
        ->and(Island::where('external_ref', 'A2')->value('status'))->toBe('pending');

    Http::swap(new Factory);
    Http::fake(['broker.example.test/*' => Http::response('<list><island><ref>A1</ref><status>sold</status></island></list>')]);
    app(SyncListingFeed::class)($host->fresh());
    expect($island->fresh()->status)->toBe('sold');

    $host->update(['permission_status' => 'sent']);
    expect(fn () => app(SyncListingFeed::class)($host->fresh()))->toThrow(RuntimeException::class);
});

it('fills the form only from the broker\'s own site', function () {
    $lead = new OutreachLead(['domain' => 'isles.example.test']);
    app()->instance(AgentBrain::class, new class implements AgentBrain
    {
        public function configured(): bool
        {
            return true;
        }

        public function answer(string $system, array $messages): AgentAnswer
        {
            return AgentAnswer::fromArray(['reply' => "island_name: Coral Key\ncountry_code: PH\nprice: 450000\nowner_email: x@y.z"], 'test', 0, 0);
        }
    });
    Http::fake(['isles.example.test/robots.txt' => Http::response(''), 'isles.example.test/*' => Http::response('<html><body>Coral Key for sale</body></html>')]);

    expect(app(DraftFromLink::class)($lead, 'https://isles.example.test/coral'))->toBe(['island_name' => 'Coral Key', 'country_code' => 'PH', 'price' => '450000'])
        ->and(fn () => app(DraftFromLink::class)($lead, 'https://other.example.test/coral'))->toThrow(RuntimeException::class)
        ->and(fn () => app(DraftFromLink::class)($lead, 'https://isles.example.test.evil.test/x'))->toThrow(RuntimeException::class);
});

it('records a claim as a task and shows countries in the goal', function () {
    Mail::fake();
    $island = Island::factory()->create(['status' => 'live', 'listing_type' => 'sale', 'country_code' => 'PH']);

    $this->post(route('enquiries.store', $island->slug), ['type' => 'report', 'claim' => '1', 'name' => 'Ann', 'email' => 'ann@example.com', 'message' => 'I own this island.'])->assertSessionHasNoErrors();

    expect(Enquiry::sole()->message)->toStartWith('THIS IS MY LISTING')
        ->and(Task::where('title', 'like', 'Listing claimed by ann@example.com%')->count())->toBe(1)
        ->and(ListingGoal::byCountry())->toBe(['PH' => 1]);
});
