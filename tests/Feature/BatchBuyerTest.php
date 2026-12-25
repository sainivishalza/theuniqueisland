<?php

use App\Models\Enquiry;
use App\Models\Island;
use App\Settings\PanelSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(fn () => Mail::fake());

function similarAsk(array $also): array
{
    return ['type' => 'buy', 'name' => 'Ann', 'email' => 'ann@example.com', 'message' => 'I would like to know more.', 'also' => $also];
}

it('sends the enquiry to ticked similar islands only when the owner switched it on', function () {
    [$one, $two] = Island::factory()->count(2)->create(['status' => 'live', 'listing_type' => 'sale']);

    $this->post(route('enquiries.store', $one->slug), similarAsk([$two->slug]))->assertSessionHasNoErrors();
    expect(Enquiry::count())->toBe(1);

    $panels = app(PanelSettings::class);
    $panels->enquiry_similar = true;
    $panels->save();

    $this->post(route('enquiries.store', $one->slug), similarAsk([$two->slug, $one->slug, 'no-such-island']))->assertSessionHasNoErrors();
    expect(Enquiry::where('island_id', $two->id)->sole()->message)->toContain('asking about similar islands')
        ->and(Enquiry::where('island_id', $one->id)->count())->toBe(2);
});

it('shows when the host last confirmed, the photo credit switch off by default and the checklist link', function () {
    $island = Island::factory()->create(['status' => 'live', 'listing_type' => 'sale']);
    $island->host->update(['availability_confirmed_at' => '2026-12-01']);

    $this->get(route('islands.show', $island->slug))->assertOk()
        ->assertSee('Availability last confirmed by the host on 1 Dec 2026')
        ->assertSee('What to check before you make an offer')
        ->assertSee('Speak instead of typing')
        ->assertDontSee('Also ask about these similar islands')
        ->assertDontSee('Photos supplied by');
});
