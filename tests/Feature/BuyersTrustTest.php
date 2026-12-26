<?php

use App\Models\Island;
use App\Settings\PanelSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('says when a listing was last updated and shows no fee estimate without a checked guide', function () {
    $island = Island::factory()->create(['status' => 'live', 'listing_type' => 'sale', 'sale_price' => 500000]);

    $this->get(route('islands.show', $island->slug))->assertOk()->assertSee('data-updated', false)->assertDontSee('data-fees', false)->assertSee('data-book-call', false);
    $this->get('/press')->assertOk()->assertSee('data-press-kit', false);
});

it('shows the referral page only when the owner switches it on', function () {
    $this->get('/refer')->assertNotFound();

    $panels = app(PanelSettings::class);
    $panels->referral_page = true;
    $panels->save();

    $this->get('/refer')->assertOk()->assertSee('Send us a buyer');
});
