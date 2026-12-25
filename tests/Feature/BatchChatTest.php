<?php

use App\Actions\Agent\ChatReply;
use App\Models\AgentChat;
use App\Models\AgentDraft;
use App\Models\AiProvider;
use App\Models\Task;
use App\Notifications\AiRunningOut;
use App\Support\Agent\AgentAnswer;
use App\Support\Agent\AgentBrain;
use App\Support\Agent\AgentContext;
use App\Support\Agent\AgentUnavailable;
use App\Support\Agent\OpenAiCompatibleBrain;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function () {
    AiProvider::query()->delete();
    Notification::fake();
});

function aiRow(string $name, array $more = []): AiProvider
{
    return AiProvider::create(['name' => $name, 'base_url' => "https://{$name}.example.test/v1", 'model' => 'm', 'api_key' => 'k', 'sort' => 1] + $more);
}

function aiOk(): array
{
    return ['choices' => [['message' => ['content' => '{"reply": "ok"}']]]];
}

it('rests a service that is over its limit until the time it gives, and tells the owner when only one is left', function () {
    config(['agent.alert_email' => 'owner@example.test']);
    $one = aiRow('one', ['sort' => 1]);
    aiRow('two', ['sort' => 2]);
    Http::fake(['one.example.test/*' => Http::response(['error' => []], 429, ['Retry-After' => '3600']), 'two.example.test/*' => Http::response(aiOk())]);

    (new OpenAiCompatibleBrain)->answer('Rules', [['role' => 'user', 'content' => 'Hi']]);
    expect($one->fresh()->paused_until->diffInMinutes(now(), true))->toBeGreaterThan(55);
    Notification::assertSentOnDemandTimes(AiRunningOut::class, 1);

    (new OpenAiCompatibleBrain)->answer('Rules', [['role' => 'user', 'content' => 'Hi']]);
    Http::assertSentCount(3);
    Notification::assertSentOnDemandTimes(AiRunningOut::class, 1);
});

it('keeps a chat-only service for the chat box', function () {
    aiRow('kept', ['chat_only' => true]);
    Http::fake(['*' => Http::response(aiOk())]);

    expect(fn () => (new OpenAiCompatibleBrain)->answer('Written reply rules', []))->toThrow(AgentUnavailable::class);
    expect((new OpenAiCompatibleBrain)->answer(AgentContext::system(chat: true), [])->reply)->toBe('ok')
        ->and((new OpenAiCompatibleBrain)->configured())->toBeTrue();
});

it('takes a WhatsApp number after a hand-over, and can hand the same chat over again', function () {
    expect(ChatReply::phone('call me on +91 98765-43210 please'))->toBe('+91 98765-43210')->and(ChatReply::phone('we are 4 people, budget 250,000'))->toBeNull();

    $chat = AgentChat::create(['token' => fake()->uuid(), 'messages' => []]);
    app(ChatReply::class)($chat, 'I want to make an offer');
    expect(app(ChatReply::class)($chat->refresh(), 'my number is 98765 43210')['state'])->toBe('thanks')
        ->and($chat->refresh()->phone)->toBe('98765 43210')->and(AgentDraft::sole()->incoming)->toContain('98765 43210');

    $chat->update(['handed_off_at' => null]);
    app(ChatReply::class)($chat->refresh(), 'Our offer stands');
    expect(AgentDraft::count())->toBe(1)->and($chat->refresh()->handed_off_at)->not->toBeNull();
});

it('turns the week\'s chat questions into one FAQ task, without addresses or numbers', function () {
    config(['agent.enabled' => true]);
    $brain = new class implements AgentBrain
    {
        public array $seen = [];

        public function configured(): bool
        {
            return true;
        }

        public function answer(string $system, array $messages): AgentAnswer
        {
            $this->seen[] = $messages[0]['content'];

            return AgentAnswer::fromArray(['reply' => 'Q: Who can buy? A: (you to answer)'], 'test', 0, 0);
        }
    };
    app()->instance(AgentBrain::class, $brain);
    AgentChat::create(['token' => fake()->uuid(), 'messages' => [['role' => 'user', 'text' => 'Can a foreigner buy in Fiji?'], ['role' => 'user', 'text' => 'Mail me at a.b@example.com about Fiji'], ['role' => 'user', 'text' => 'How do I get to the island?']]]);

    $this->artisan('faq:suggest')->assertSuccessful();
    $this->artisan('faq:suggest')->assertSuccessful();

    expect(Task::count())->toBe(1)->and(Task::sole()->note)->toContain('Who can buy?')->and($brain->seen[0])->not->toContain('a.b@example.com');
});
