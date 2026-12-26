<?php

use App\Mail\IslandList;
use App\Models\Island;
use App\Settings\PanelSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Honeypot\ProtectAgainstSpam;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutMiddleware(ProtectAgainstSpam::class);
    $this->island = Island::factory()->create(['status' => 'live', 'listing_type' => 'sale', 'sale_price' => 500000]);
});

it('lets a guest keep islands without an account and see them on one page', function () {
    $this->get('/buy')->assertOk()->assertSee('data-guest-save', false)->assertSee('data-search-alerts', false);
    $this->get('/saved?i[]='.$this->island->slug)->assertOk()->assertSee($this->island->getTranslation('title', 'en'))->assertDontSee('data-email-islands', false);
    $this->get('/saved')->assertOk()->assertSee('Nothing saved yet');
});

it('emails the picked islands only when switched on, once an hour', function () {
    Mail::fake();
    $data = ['email' => 'guest@buyer.test', 'i' => [$this->island->slug]];
    $this->post('/saved/email', $data)->assertNotFound();

    $panels = app(PanelSettings::class);
    $panels->email_islands = true;
    $panels->save();
    $this->post('/saved/email', $data)->assertRedirect();
    $this->post('/saved/email', $data)->assertRedirect();

    Mail::assertQueued(IslandList::class, 1);
    expect((new IslandList([$this->island->id]))->render())->toContain(route('islands.show', $this->island->slug));
});
