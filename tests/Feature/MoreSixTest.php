<?php

use App\Filament\Resources\Deals\Pages\ManageDeals;
use App\Filament\Resources\Tasks\Pages\ManageTasks;
use App\Models\BuyerAlert;
use App\Models\Deal;
use App\Models\Island;
use App\Models\MailMessage;
use App\Models\Page;
use App\Models\Task;
use App\Models\User;
use App\Support\IslandTimeline;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    config(['mail.default' => 'array']);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('super_admin');
});

it('emails a buyer only new matches, once', function () {
    BuyerAlert::create(['name' => 'Sam', 'email' => 'sam@example.test', 'country_code' => 'PH', 'listing' => 'sale', 'max_price' => 200000, 'currency' => 'USD', 'send_to_buyer' => true, 'active' => true]);
    $this->travel(1)->hours();
    Island::factory()->create(['status' => 'live', 'country_code' => 'PH', 'listing_type' => 'sale', 'sale_price' => 100000, 'sale_currency' => 'USD', 'published_at' => now(), 'title' => ['en' => 'Match Cay']]);
    Island::factory()->create(['status' => 'live', 'country_code' => 'PH', 'listing_type' => 'sale', 'sale_price' => 900000, 'sale_currency' => 'USD', 'published_at' => now(), 'title' => ['en' => 'Dear Cay']]);
    $this->travel(1)->hours();

    $this->artisan('reminders:daily');
    $this->artisan('reminders:daily');
    expect(MailMessage::sole()->body)->toContain('Match Cay')->not->toContain('Dear Cay');
});

it('records offers and adds a task from a deal', function () {
    $deal = Deal::create(['buyer_name' => 'Sam', 'stage' => 'lead', 'currency' => 'USD']);
    Livewire::actingAs($this->admin)->test(ManageDeals::class)
        ->callTableAction('offers', $deal, ['by' => 'buyer', 'amount' => 90000, 'currency' => 'USD'])->assertHasNoTableActionErrors()
        ->callTableAction('task', $deal, ['title' => 'Call Sam', 'due_on' => now()->toDateString()])->assertHasNoTableActionErrors();
    expect($deal->fresh()->stage)->toBe('offer')->and($deal->offers()->count())->toBe(1)->and(Task::sole()->deal_id)->toBe($deal->id);
    Livewire::actingAs($this->admin)->test(ManageTasks::class)->callTableAction('done', Task::sole());
    expect(Task::sole()->done_at)->not->toBeNull();
});

it('previews an unpublished page for staff only', function () {
    $page = Page::create(['slug' => 'draft-guide', 'kind' => 'guide', 'is_published' => false, 'title' => ['en' => 'Draft guide'], 'blocks' => []]);
    $this->actingAs(User::factory()->create())->get('/admin/page-preview/'.$page->id)->assertForbidden();
    $this->actingAs($this->admin)->get('/admin/page-preview/'.$page->id)->assertOk()->assertSee('Draft guide');
});

it('builds an island timeline and a slideshow only when there are photos', function () {
    Storage::fake('public');
    $island = Island::factory()->create(['status' => 'live', 'published_at' => now()]);
    expect(IslandTimeline::for($island)->pluck('what')->all())->toContain('Published', 'Listing created');
    $this->get('/island/'.$island->slug.'/slideshow')->assertNotFound();
});
