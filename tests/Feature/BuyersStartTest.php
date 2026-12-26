<?php

use App\Actions\Enquiries\SubmitEnquiry;
use App\Mail\EnquiryConfirmation;
use App\Models\Host;
use App\Models\Island;
use App\Models\SocialPost;
use App\Settings\PanelSettings;
use App\Settings\SiteSettings;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

function buyIsland(array $attributes = []): Island
{
    test()->seed(RolesSeeder::class);

    return Island::factory()->create($attributes + ['status' => 'live', 'listing_type' => 'sale']);
}

it('puts the search engine codes in the page only when they are filled', function () {
    $this->get('/about')->assertOk()->assertDontSee('google-site-verification', false);

    $site = app(SiteSettings::class);
    $site->google_verification = 'g-code_1';
    $site->bing_verification = 'B123';
    $site->save();

    $this->get('/contact')->assertSee('<meta name="google-site-verification" content="g-code_1">', false)->assertSee('<meta name="msvalidate.01" content="B123">', false);
});

it('sends an anonymous first reply only when switched on, once a day, without repeating the name', function () {
    Mail::fake();
    $island = buyIsland();
    $data = ['type' => 'buy', 'name' => 'Visit spam.example', 'email' => 'new@buyer.test', 'message' => 'I am interested in this island.'];

    app(SubmitEnquiry::class)($island, $data);
    Mail::assertNotQueued(EnquiryConfirmation::class);

    $panels = app(PanelSettings::class);
    $panels->auto_first_reply = true;
    $panels->save();
    app(SubmitEnquiry::class)($island, $data);
    app(SubmitEnquiry::class)($island, $data);

    Mail::assertQueued(EnquiryConfirmation::class, 1);
    Mail::assertQueued(EnquiryConfirmation::class, fn (EnquiryConfirmation $m) => $m->nameless && ! str_contains($m->render(), 'spam.example'));
});

it('asks for the price on a listing without one and offers WhatsApp on phones', function () {
    $site = app(SiteSettings::class);
    $site->whatsapp = '+91 98765 43210';
    $site->save();
    $island = buyIsland(['sale_price' => null]);

    $this->get(route('islands.show', $island->slug))->assertOk()->assertSee('data-ask-price', false)
        ->assertSee('data-sticky-whatsapp', false)->assertSee('What is the asking price of', false);
});

it('shows a broker a buyer link for each live listing', function () {
    $island = buyIsland();
    $host = Host::findOrFail($island->host_id);
    $host->update(['status' => 'approved']);
    $host->user->assignRole('host');

    $this->actingAs($host->user)->get(route('host.dashboard'))->assertOk()->assertSee('ref=host-'.$host->id, false);
});

it('posts nothing daily while switched off', function () {
    buyIsland();

    $this->artisan('social:daily')->assertSuccessful();

    expect(SocialPost::count())->toBe(0);
});
