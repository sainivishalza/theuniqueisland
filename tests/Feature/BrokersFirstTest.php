<?php

use App\Actions\Outreach\DraftLeadInvitation;
use App\Actions\Outreach\ListFromLinks;
use App\Filament\Resources\OutreachLeads\Pages\ManageOutreachLeads;
use App\Models\Island;
use App\Models\OutreachLead;
use App\Models\User;
use App\Settings\OutreachSettings;
use App\Support\Agent\AgentAnswer;
use App\Support\Agent\AgentBrain;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    config(['agent.enabled' => false]);
    $this->lead = fn (array $attrs = []) => OutreachLead::create($attrs + ['kind' => 'broker', 'name' => 'Isles Co', 'domain' => 'isles.example.test',
        'website' => 'https://isles.example.test/', 'email' => 'info@isles.example.test', 'status' => 'replied', 'contacted_at' => now(), 'score' => 1]);
});

it('looks for island brokers and owners only, until law firms are switched back on', function () {
    $s = app(OutreachSettings::class);

    expect($s->find_lawyers)->toBeFalse()->and($s->broker_searches)->toContain('"private island for sale by owner"');
});

it('asks a broker, and only a broker, to reply with a link to their listings', function () {
    $sentence = 'reply with the link to your listings';

    expect(app(DraftLeadInvitation::class)(($this->lead)(['status' => 'found']))->body)->toContain($sentence)
        ->and(app(DraftLeadInvitation::class)(($this->lead)(['kind' => 'lawyer', 'status' => 'found', 'domain' => 'law.example.test', 'email' => 'info@law.example.test']))->body)->not->toContain($sentence);
});

it('adds islands from the links a broker sent, waiting for review and without emailing them', function () {
    Mail::fake();
    Notification::fake();
    config(['agent.enabled' => true]);
    app()->instance(AgentBrain::class, new class implements AgentBrain
    {
        public function configured(): bool
        {
            return true;
        }

        public function answer(string $system, array $messages): AgentAnswer
        {
            return AgentAnswer::fromArray(['reply' => "island_name: Coral Key\ncountry_code: PH\nprice: USD 450,000\ncurrency: USD\ndescription: A small island with a beach."], 'test', 0, 0);
        }
    });
    Http::fake(['isles.example.test/robots.txt' => Http::response(''), 'isles.example.test/*' => Http::response('<html><body>Coral Key for sale</body></html>')]);
    $lead = ($this->lead)();

    $result = app(ListFromLinks::class)($lead, ['https://isles.example.test/coral', 'https://other.example.test/x']);
    $island = Island::sole();

    expect($result['added'])->toBe(1)->and($result['problems'])->toHaveCount(1)
        ->and($island->status)->toBe('pending')->and((float) $island->sale_price)->toBe(450000.0)->and($island->source_url)->toBe('https://isles.example.test/coral')
        ->and($lead->fresh()->status)->toBe('joined')
        ->and(app(ListFromLinks::class)($lead->fresh(), ['https://isles.example.test/coral'])['added'])->toBe(0);
    Mail::assertNothingSent();
    Notification::assertNotSentTo($island->host->user, ResetPassword::class);
});

it('has the button in Admin and will not run it without the broker having asked', function () {
    $admin = User::factory()->create();
    $admin->assignRole('super_admin');
    $lead = ($this->lead)();

    Livewire::actingAs($admin)->test(ManageOutreachLeads::class)->set('activeTab', 'all')
        ->callTableAction('fromLinks', $lead, ['links' => 'https://isles.example.test/coral', 'agreed' => false])
        ->assertHasTableActionErrors(['agreed']);
    expect(Island::count())->toBe(0);
});
