<?php

use App\Http\Middleware\SecurityHeaders;
use App\Jobs\PingIndexNow;
use App\Models\Island;
use App\Models\Page;
use App\Settings\IntegrationSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

function indexNowOn(): void
{
    $settings = app(IntegrationSettings::class);
    $settings->indexnow = true;
    $settings->save();
}

it('keeps the extra views of a listing out of search results, but not the listing itself', function () {
    $island = Island::factory()->create(['status' => 'live', 'story_enabled' => true]);

    foreach (['islands.passport', 'islands.brochure', 'islands.access', 'islands.slideshow', 'islands.story'] as $route) {
        // The slideshow answers 404 for a listing without photos; the header is on it either way.
        $this->get(route($route, $island->slug))->assertHeader('X-Robots-Tag', 'noindex, follow');
    }
    $this->get(route('islands.show', $island->slug))->assertOk()->assertHeaderMissing('X-Robots-Tag');
    $this->get(route('islands.story', $island->slug).'?lang=es')->assertHeader('X-Robots-Tag', 'noindex, follow');
});

/** Every page that needs a login or a signed link. A new one that is left off the list fails here. */
it('keeps every private address out of search results', function () {
    $private = collect(Route::getRoutes()->getRoutes())->filter(fn ($route) => in_array('GET', $route->methods(), true)
        && collect($route->gatherMiddleware())->contains(fn ($m) => is_string($m) && ($m === 'signed' || $m === 'auth' || str_contains($m, 'Authenticate') || str_contains($m, 'ValidateSignature'))))
        ->map(fn ($route) => preg_replace('/\{[^}]+\}/', '1', $route->uri()));

    expect($private->count())->toBeGreaterThan(50);
    $missed = $private->reject(fn (string $uri) => SecurityHeaders::isPrivatePath(Request::create('/'.$uri)))->values()->all();
    expect($missed)->toBe([]);

    $this->artisan('sitemap:generate')->assertSuccessful();
    expect(file_get_contents(public_path('sitemap.xml')))->not->toMatch('#<loc>[^<]*/(admin|account|host/(?!become)|partner<|staff/|broker/|deal/|private/|login|register|saved)#');
    expect(file_get_contents(public_path('robots.txt')))->toContain('Disallow: /deal/')->toContain('Disallow: /private/')->toContain('Allow: /host/become')->not->toContain('Disallow: /island');
});

it('tells search engines when a published page or a live listing changes', function () {
    Queue::fake();
    $island = Island::factory()->create(['status' => 'live', 'is_private' => false, 'sale_price' => 500000]);
    indexNowOn();

    $island->update(['sale_price' => 400000]);
    $island->update(['max_guests' => 4]);
    Queue::assertPushed(PingIndexNow::class, 1);

    $page = Page::create(['slug' => 'a-new-guide', 'kind' => 'guide', 'is_published' => false, 'title' => ['en' => 'A guide'], 'blocks' => []]);
    Queue::assertPushed(PingIndexNow::class, 1);
    $page->update(['is_published' => true]);
    Queue::assertPushed(PingIndexNow::class, fn (PingIndexNow $job) => $job->address === route('guides.show', 'a-new-guide'));
});
