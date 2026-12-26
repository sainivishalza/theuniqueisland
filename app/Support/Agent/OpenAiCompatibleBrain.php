<?php

namespace App\Support\Agent;

use App\Models\AiProvider;
use App\Notifications\AiRunningOut;
use App\Settings\SiteSettings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Asks AI providers in turn through the OpenAI-compatible chat completions format, using Laravel's own HTTP client.
 *
 * Order: the active providers in Admin, AI providers (by their sort order), then any set up in the server's environment as a backup.
 * A provider that fails, is over its limit (429) or returns no usable JSON is skipped and the next one is asked.
 * The answer records which provider and model gave it. Keys never appear in a log, an error or an answer.
 */
class OpenAiCompatibleBrain implements AgentBrain
{
    public function configured(): bool
    {
        return $this->providers() !== [];
    }

    /** @return array<int, array{name: string, url: string, key: string, model: string, record: ?AiProvider}> */
    public function providers(): array
    {
        $ready = AiProvider::where('is_active', true)->orderBy('sort')->orderBy('id')->get()
            ->map(fn (AiProvider $p) => ['name' => $p->name, 'url' => rtrim($p->base_url, '/'), 'key' => (string) $p->api_key, 'model' => $p->model, 'record' => $p])
            ->filter(fn (array $p) => $p['key'] !== '')->values()->all();

        $all = (array) config('agent.providers');
        foreach ((array) config('agent.order') as $name) {
            $p = $all[$name] ?? null;
            if ($p && ! empty($p['url']) && ! empty($p['key']) && ! empty($p['model'])) {
                $ready[] = ['name' => $name.' (server setting)', 'url' => rtrim((string) $p['url'], '/'), 'key' => (string) $p['key'], 'model' => (string) $p['model'], 'record' => null];
            }
        }

        return $ready;
    }

    public function answer(string $system, array $messages): AgentAnswer
    {
        // Only the chat box's instructions carry the chat rules, so this is how its calls are told apart.
        $chat = str_contains($system, AgentContext::CHAT_SYSTEM_EXTRA);
        $all = collect($this->providers());
        $queue = $all->reject(fn (array $p) => $p['record']?->paused_until?->isFuture() || (! $chat && $p['record']?->chat_only))
            ->sortBy(fn (array $p) => $chat && $p['record']?->chat_only ? 0 : 1)->values();
        foreach ($queue as $p) {
            $result = $this->ask($p, [['role' => 'system', 'content' => $system], ...$messages]);
            if (is_string($result)) {
                Log::warning("AI provider {$p['name']}: {$result}");

                continue;
            }

            $this->warnOwner($all->count());

            return $result;
        }
        $this->warnOwner($all->count(), allFailed: true);

        throw new AgentUnavailable('No AI provider gave a usable answer.');
    }

    /** Checks one provider with a tiny request. Returns null when it works, else a short reason safe to show. */
    public function test(AiProvider $provider): ?string
    {
        $result = $this->ask(
            ['name' => $provider->name, 'url' => rtrim($provider->base_url, '/'), 'key' => (string) $provider->api_key, 'model' => $provider->model, 'record' => $provider],
            [['role' => 'system', 'content' => 'Answer with JSON only.'], ['role' => 'user', 'content' => 'Return exactly {"reply": "ok", "intent": "general", "handoff": false, "handoff_reason": ""}']],
        );

        return is_string($result) ? $result : null;
    }

    /**
     * @param  array{name: string, url: string, key: string, model: string, record: ?AiProvider}  $p
     * @param  array<int, array{role: string, content: string}>  $messages
     * @return AgentAnswer|string the answer, or a short reason it failed
     */
    private function ask(array $p, array $messages): AgentAnswer|string
    {
        try {
            $response = Http::withToken($p['key'])->acceptJson()->timeout((int) config('agent.timeout', 60))
                ->withHeaders(['X-Title' => (string) config('app.name')])
                ->post($p['url'].'/chat/completions', ['model' => $p['model'], 'messages' => $messages, 'temperature' => 0.3, 'max_tokens' => 1500]);
        } catch (ConnectionException) {
            return $this->failed($p, 'could not be reached');
        } catch (\Throwable) {
            return $this->failed($p, 'request failed');
        }
        if (! $response->successful()) {
            if ($response->status() === 429) {
                $p['record']?->update(['paused_until' => self::pauseUntil($response->header('Retry-After'), $response->header('X-RateLimit-Reset') ?: (string) data_get($response->json(), 'error.metadata.headers.X-RateLimit-Reset'))]);
            }

            // No credit left: asking again in a minute will not help.
            if ($response->status() === 402) {
                $p['record']?->update(['paused_until' => now()->addHours(6)]);
            }

            return $this->failed($p, match ($response->status()) {
                429 => 'over its limit (HTTP 429)',
                402 => 'is out of credit (HTTP 402)',
                default => 'answered HTTP '.$response->status(),
            });
        }
        $data = self::json((string) data_get($response->json(), 'choices.0.message.content'));
        if ($data === null) {
            return $this->failed($p, 'gave no usable answer');
        }
        $p['record']?->update(['last_ok_at' => now(), 'paused_until' => null]);

        return AgentAnswer::fromArray($data, $p['name'].': '.(data_get($response->json(), 'model') ?: $p['model']),
            (int) data_get($response->json(), 'usage.prompt_tokens', 0), (int) data_get($response->json(), 'usage.completion_tokens', 0));
    }

    private function failed(array $p, string $reason): string
    {
        $p['record']?->update(['last_error' => $reason, 'last_error_at' => now()]);

        return $reason;
    }

    /** When a service that said "over limit" may be asked again: what it says, else ten minutes, and never more than a day. */
    public static function pauseUntil(?string $retryAfter, ?string $reset): Carbon
    {
        $until = match (true) {
            is_numeric($retryAfter) => now()->addSeconds((int) $retryAfter),
            // OpenRouter gives the reset time in milliseconds since 1970.
            is_numeric($reset) && (float) $reset > 1e12 => Carbon::createFromTimestamp((int) ((float) $reset / 1000)),
            default => now()->addMinutes(10),
        };

        return $until->min(now()->addDay())->max(now()->addMinute());
    }

    /** At most once in six hours: tells the owner when none, or only one, of several services still answers. */
    private function warnOwner(int $total, bool $allFailed = false): void
    {
        if ($total < 2 && ! $allFailed || ! config('agent.ai_down_alert', true)) {
            return;
        }
        $left = $allFailed ? 0 : AiProvider::where('is_active', true)->get()
            ->filter(fn (AiProvider $p) => $p->api_key !== '' && ! $p->paused_until?->isFuture() && ! ($p->last_error_at && (! $p->last_ok_at || $p->last_error_at->gt($p->last_ok_at))))->count();
        $to = config('agent.alert_email') ?: app(SiteSettings::class)->contact_email;
        if ($left > 1 || ! $to || ! Cache::add('ai-running-out:'.min($left, 1), true, now()->addHours(6))) {
            return;
        }
        rescue(fn () => Notification::route('mail', $to)->notify(new AiRunningOut($left)));
    }

    /** The first JSON object in a model's text (some models wrap it in a code fence or add a sentence). */
    public static function json(string $text): ?array
    {
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start === false || $end === false || $end < $start) {
            return null;
        }
        $data = json_decode(substr($text, $start, $end - $start + 1), true);

        return is_array($data) && array_key_exists('reply', $data) ? $data : null;
    }
}
