<?php

use App\Filament\Pages\ManageVerification;
use App\Filament\Resources\Hosts\Pages\ListHosts;
use App\Filament\Resources\Islands\Pages\ListIslands;
use App\Models\CountryRegistry;
use App\Models\Host;
use App\Models\Island;
use App\Models\OwnershipCheck;
use App\Models\Provider;
use App\Models\User;
use App\Settings\VerificationSettings;
use App\Support\Channels\ChannelRefused;
use App\Support\Verification\IdCheck;
use App\Support\Verification\OwnershipChecks;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('super_admin');
    $seller = User::factory()->create(['name' => 'Maria Santos']);
    $this->host = Host::factory()->create(['user_id' => $seller->id, 'status' => 'approved']);
    $this->island = Island::factory()->create(['host_id' => $this->host->id, 'country_code' => 'PH', 'status' => 'live', 'verification' => ['documents_seen', 'host_called']]);
    $this->firm = Provider::create(['kind' => 'lawyer', 'name' => 'Reyes Law', 'country_code' => 'PH', 'contact' => 'office@reyes.test', 'is_published' => true, 'consented_on' => today()]);
    $this->sumsub = function () {
        $s = app(VerificationSettings::class);
        $s->id_enabled = true;
        $s->id_provider = 'sumsub';
        $s->sumsub_app_token = 'sbx:app-token-123';
        $s->sumsub_secret = 'sumsub-secret-456';
        $s->webhook_secret = 'hook-secret-789';
        $s->save();
    };
});

it('gives the Verified badge only after an approved partner lawyer confirmed ownership', function () {
    expect($this->island->fresh()->is_verified)->toBeFalse();
    $this->island->update(['verification' => ['documents_seen', 'host_called', 'lawyer_confirmed']]); // cannot be ticked by hand
    expect($this->island->fresh()->is_verified)->toBeFalse()->and($this->island->fresh()->verification)->not->toContain('lawyer_confirmed');

    $hidden = Provider::create(['kind' => 'lawyer', 'name' => 'Hidden Law', 'country_code' => 'PH', 'contact' => 'x', 'is_published' => false]);
    expect(fn () => app(OwnershipChecks::class)->lawyer($this->island, $hidden, today()->toDateString(), $this->admin))->toThrow(ChannelRefused::class);

    Livewire::actingAs($this->admin)->test(ListIslands::class)
        ->callTableAction('lawyerConfirmed', $this->island, ['provider_id' => $this->firm->id, 'confirmed_on' => today()->toDateString(), 'note' => 'Title TCT-123 is in the seller\'s name.'])
        ->assertHasNoTableActionErrors();
    $island = $this->island->fresh();
    expect($island->is_verified)->toBeTrue()->and($island->verification)->toContain('lawyer_confirmed')
        ->and(OwnershipCheck::where('kind', 'lawyer')->sole()->provider)->toBe('Reyes Law');
    $this->get('/island/'.$island->slug)->assertSee('Verified listing');
    $this->get('/how-we-verify')->assertSee('An independent partner lawyer must also confirm in writing');
});

it('runs the agent\'s first checks and lists what to look at', function () {
    $check = app(OwnershipChecks::class)->firstPass($this->island);
    expect($check->status)->toBe('needs_review')->and($check->details['problems'])->toContain('No ownership documents are uploaded.')
        ->toContain('The owner\'s name on the title is not filled in.')->toContain('The seller has not done an ID check.');

    $this->island->update(['title_owner_name' => 'Juan Dela Cruz']);
    expect(collect(app(OwnershipChecks::class)->firstPass($this->island->fresh())->details['problems'])->contains(fn ($p) => str_contains($p, 'does not match')))->toBeTrue()
        ->and(OwnershipChecks::namesMatch('SANTOS, María', 'maria santos'))->toBeTrue()
        ->and(OwnershipChecks::namesMatch('Maria Santos', 'Maria Santos Reyes'))->toBeFalse()
        ->and(OwnershipChecks::namesMatch('Maria Santos', 'Registered owner: MARIA SANTOS, Palawan', true))->toBeTrue();
});

it('looks a title up only where the registry allows it, and otherwise gives a link and checklist', function () {
    expect(fn () => app(OwnershipChecks::class)->registry($this->island))->toThrow(ChannelRefused::class);
    $registry = CountryRegistry::create(['country_code' => 'PH', 'name' => 'Land Registration Authority', 'url' => 'https://lra.gov.ph', 'access' => 'login', 'checklist' => "Owner's name matches"]);
    Http::fake();
    $byHand = app(OwnershipChecks::class)->registry($this->island);
    expect($byHand->status)->toBe('pending')->and($byHand->details['by_hand'])->toBeTrue()->and($byHand->details['checklist'])->toBe("Owner's name matches");
    Http::assertNothingSent();

    $registry->update(['access' => 'open_search', 'lookup_url' => 'https://registry.example.test/title?no={title}', 'automation_allowed' => true]);
    $this->island->update(['title_number' => 'TCT 123', 'title_owner_name' => 'Maria Santos']);
    Http::fake(['registry.example.test/*' => Http::sequence()->push('<p>Registered owner: MARIA SANTOS</p>')->push('<p>Registered owner: Someone Else</p>')]);
    expect(app(OwnershipChecks::class)->registry($this->island->fresh())->status)->toBe('passed')
        ->and(app(OwnershipChecks::class)->registry($this->island->fresh())->status)->toBe('needs_review');
    Http::assertSent(fn ($r) => $r->url() === 'https://registry.example.test/title?no=TCT%20123');
});

it('starts a paid ID check only when the owner sets it up, and reads only signed results', function () {
    expect(fn () => app(IdCheck::class)->start($this->host))->toThrow(ChannelRefused::class);
    Livewire::actingAs($this->admin)->test(ListHosts::class)->assertTableActionHidden('idCheck', $this->host);

    ($this->sumsub)();
    Http::fake([
        'api.sumsub.com/resources/applicants*' => Http::response(['id' => 'app-1']),
        'api.sumsub.com/resources/sdkIntegrations/*' => Http::response(['url' => 'https://in.sumsub.com/websdk/p/abc']),
    ]);
    Livewire::actingAs($this->admin)->test(ListHosts::class)->callTableAction('idCheck', $this->host)->assertNotified();
    $check = OwnershipCheck::where('kind', 'id')->sole();
    expect($check->status)->toBe('pending')->and($check->reference)->toBe('app-1')->and($check->details['link'])->toBe('https://in.sumsub.com/websdk/p/abc');
    Http::assertSent(fn ($r) => str_contains($r->url(), '/resources/applicants') && $r->hasHeader('X-App-Token', 'sbx:app-token-123')
        && $r->header('X-App-Access-Sig')[0] === hash_hmac('sha256', $r->header('X-App-Access-Ts')[0].'POST/resources/applicants?levelName=basic-kyc-level'.$r->body(), 'sumsub-secret-456'));

    $body = json_encode(['type' => 'applicantReviewed', 'applicantId' => 'app-1', 'reviewResult' => ['reviewAnswer' => 'GREEN']]);
    $post = fn (string $sig) => $this->call('POST', route('webhooks.id-check', 'sumsub'), [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_PAYLOAD_DIGEST' => $sig], $body);
    $post('forged')->assertForbidden();
    expect($check->fresh()->status)->toBe('pending');
    $post(hash_hmac('sha256', $body, 'hook-secret-789'))->assertOk();
    expect($check->fresh()->status)->toBe('passed');
});

it('keeps ID check keys encrypted and never shows them on the admin page', function () {
    ($this->sumsub)();
    expect((string) DB::table('settings')->where('group', 'verification')->where('name', 'sumsub_secret')->value('payload'))->not->toContain('sumsub-secret-456');
    Livewire::actingAs($this->admin)->test(ManageVerification::class)->assertOk()->assertDontSee('sumsub-secret-456')->assertDontSee('hook-secret-789')->assertSee('Saved. Leave empty to keep it.')
        ->fillForm(['needs_lawyer' => true, 'id_enabled' => true, 'id_provider' => 'sumsub', 'sumsub_level' => 'basic-kyc-level', 'sumsub_secret' => '', 'sumsub_app_token' => '', 'webhook_secret' => ''])
        ->call('save')->assertHasNoFormErrors();
    app()->forgetInstance(VerificationSettings::class);
    expect(app(VerificationSettings::class)->sumsub_secret)->toBe('sumsub-secret-456');
    $host = User::factory()->create();
    $host->assignRole('host');
    $this->actingAs($host)->get(ManageVerification::getUrl())->assertForbidden();
});
