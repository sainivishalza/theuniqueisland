<?php

use App\Models\CallbackRequest;
use App\Settings\IntegrationSettings;
use App\Support\Agent\AgentAnswer;
use App\Support\Agent\AgentBrain;
use App\Support\Agent\Tidy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(fn () => config(['agent.alert_email' => 'owner@example.test', 'agent.daily_summary' => true]));

it('sends the morning message on Telegram only when switched on', function () {
    Mail::fake();
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
    CallbackRequest::create(['name' => 'Ravi', 'email' => 'r@example.com', 'phone' => '+911234567890', 'topic' => 'buying', 'status' => 'new']);

    $this->artisan('summary:daily')->assertSuccessful();
    Http::assertNothingSent();

    $settings = app(IntegrationSettings::class);
    $settings->morning_telegram = true;
    $settings->telegram_token = 'test-token';
    $settings->telegram_owner_chat = '42';
    $settings->save();
    $this->artisan('summary:daily')->assertSuccessful();

    Http::assertSent(fn ($request) => $request['chat_id'] === '42' && str_contains($request['text'], 'Ravi +911234567890') && count($request['reply_markup']['inline_keyboard']) === 4);
});

it('rewrites rough words without sending anything', function () {
    app()->instance(AgentBrain::class, new class implements AgentBrain
    {
        public function configured(): bool
        {
            return true;
        }

        public function answer(string $system, array $messages): AgentAnswer
        {
            return AgentAnswer::fromArray(['reply' => 'Hello, the island is available.'], 'test', 0, 0);
        }
    });

    expect(Tidy::rewrite('helo island availble'))->toBe('Hello, the island is available.');
});
