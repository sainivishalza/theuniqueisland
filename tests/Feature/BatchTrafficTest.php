<?php

use App\Actions\Seo\ImportSearchTerms;
use App\Actions\Seo\TranslateGuide;
use App\Jobs\PingIndexNow;
use App\Models\Island;
use App\Models\Page;
use App\Models\SearchTerm;
use App\Settings\IntegrationSettings;
use App\Support\Agent\AgentAnswer;
use App\Support\Agent\AgentBrain;
use Database\Seeders\CountrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed(CountrySeeder::class));

it('pings IndexNow for a new listing only when switched on', function () {
    Queue::fake();
    Island::factory()->create(['status' => 'draft'])->update(['status' => 'live']);
    Queue::assertNotPushed(PingIndexNow::class);

    $settings = app(IntegrationSettings::class);
    $settings->indexnow = true;
    $settings->save();
    Island::factory()->create(['status' => 'draft'])->update(['status' => 'live']);
    Queue::assertPushed(PingIndexNow::class, 1);
    $this->get('/indexnow.txt')->assertOk()->assertSee(PingIndexNow::key());
});

it('imports a Search Console export and replaces the earlier one', function () {
    $file = tempnam(sys_get_temp_dir(), 'gsc');
    file_put_contents($file, "Top queries,Clicks,Impressions,CTR,Position\nbuy island fiji,3,90,3%,14.2\n");

    app(ImportSearchTerms::class)($file);
    app(ImportSearchTerms::class)($file);

    expect(SearchTerm::sole()->only(['kind', 'term', 'impressions']))->toBe(['kind' => 'query', 'term' => 'buy island fiji', 'impressions' => 90]);
    file_put_contents($file, "a,b\n1,2\n");
    expect(fn () => app(ImportSearchTerms::class)($file))->toThrow(RuntimeException::class);
});

it('makes an unpublished translation of a guide', function () {
    app()->instance(AgentBrain::class, new class implements AgentBrain
    {
        public function configured(): bool
        {
            return true;
        }

        public function answer(string $system, array $messages): AgentAnswer
        {
            return AgentAnswer::fromArray(['reply' => 'ES '.$messages[0]['content']], 'test', 0, 0);
        }
    });
    $guide = Page::create(['slug' => 'buying-in-fiji', 'kind' => 'guide', 'title' => ['en' => 'Buying in Fiji'], 'blocks' => [['type' => 'text', 'data' => ['text' => 'Ask a lawyer.']]], 'is_published' => true]);

    $copy = app(TranslateGuide::class)($guide, 'es');

    expect($copy->slug)->toBe('buying-in-fiji--es')->and($copy->is_published)->toBeFalse()
        ->and($copy->blocks)->toBe([['type' => 'text', 'data' => ['text' => 'ES Ask a lawyer.']]]);
});

it('shows the rules comparison, the month page and the badge', function () {
    Island::factory()->create(['status' => 'live', 'published_at' => now(), 'title' => ['en' => 'Fresh Cay'], 'is_demo' => false]);

    $this->get(route('rules.compare', ['a' => 'PH']))->assertOk()->assertSee('No country guides have been checked yet.');
    $this->get(route('new-and-sold'))->assertOk()->assertSee('Fresh Cay');
    $this->get(route('new-and-sold', '2001-01'))->assertNotFound();
    $this->get(route('badge.listed'))->assertOk()->assertHeader('Content-Type', 'image/svg+xml')->assertSee('LISTED ON', false);
});
