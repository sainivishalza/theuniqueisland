<?php

use App\Filament\Resources\AiProviders\Pages\ManageAiProviders;
use App\Models\AiProvider;
use App\Models\User;
use App\Support\Agent\OpenAiCompatibleBrain;
use App\Support\Agent\ProviderPresets;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    config(['agent.providers' => [], 'agent.ai_down_alert' => false]);
    AiProvider::query()->delete(); // the services an earlier migration adds without keys
    $admin = User::factory()->create();
    $admin->assignRole('super_admin');
    $this->actingAs($admin);
});

it('fills the address and model from the company, and places it in the suggested order', function () {
    AiProvider::create(['name' => 'OpenRouter', 'base_url' => 'https://openrouter.ai/api/v1', 'model' => 'openrouter/free', 'api_key' => 'k', 'sort' => 1]);

    Livewire::test(ManageAiProviders::class)->mountAction('create')->setActionData(['service' => 'gemini'])
        ->assertActionDataSet(['base_url' => ProviderPresets::ALL['gemini']['base_url'], 'model' => 'gemini-3.8-flash'])
        ->setActionData(['api_key' => 'key-123'])->callMountedAction()->assertHasNoActionErrors();

    expect(AiProvider::orderBy('sort')->pluck('name')->all())->toBe(['Google AI Studio (Gemini)', 'OpenRouter']);
});

it('asks Cloudflare for the account ID and will not save the address without it', function () {
    $page = Livewire::test(ManageAiProviders::class)->mountAction('create')->setActionData(['service' => 'cloudflare'])->setActionData(['api_key' => 'key-123']);
    $page->callMountedAction()->assertHasActionErrors(['base_url']);

    $page->setActionData(['account_id' => 'abc123'])->callMountedAction()->assertHasNoActionErrors();
    expect(AiProvider::sole()->base_url)->toBe('https://api.cloudflare.com/client/v4/accounts/abc123/ai/v1')
        ->and(ProviderPresets::keyFor(AiProvider::sole()->base_url))->toBe('cloudflare');
});

it('moves to the next service on a limit or no credit, and rests the one that has no credit', function (int $status) {
    AiProvider::create(['name' => 'First', 'base_url' => 'https://first.test/v1', 'model' => 'm', 'api_key' => 'k', 'sort' => 1]);
    AiProvider::create(['name' => 'Second', 'base_url' => 'https://second.test/v1', 'model' => 'm', 'api_key' => 'k', 'sort' => 2]);
    Http::fake(['first.test/*' => Http::response([], $status),
        'second.test/*' => Http::response(['choices' => [['message' => ['content' => '{"reply":"ok","intent":"general","handoff":false,"handoff_reason":""}']]]])]);

    $answer = app(OpenAiCompatibleBrain::class)->answer('system', [['role' => 'user', 'content' => 'hi']]);

    expect($answer->reply)->toBe('ok')->and($answer->model)->toStartWith('Second')
        ->and(AiProvider::where('name', 'First')->sole()->paused_until?->isFuture())->toBeTrue();
})->with([429, 402]);
