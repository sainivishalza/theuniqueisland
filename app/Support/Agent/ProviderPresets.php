<?php

namespace App\Support\Agent;

/**
 * Well-known AI services that speak the OpenAI chat format, for the admin's Company list. Each address was checked in the
 * company's own documentation in December 2026; a service whose address could not be confirmed is left to "Other".
 */
class ProviderPresets
{
    public const ALL = [
        'openrouter' => ['name' => 'OpenRouter', 'base_url' => 'https://openrouter.ai/api/v1', 'models' => ['openrouter/free'], 'keys' => 'openrouter.ai/keys', 'note' => 'Free models: 50 requests a day, 1000 after buying 10 credits.'],
        'groq' => ['name' => 'Groq', 'base_url' => 'https://api.groq.com/openai/v1', 'models' => ['openai/gpt-oss-120b', 'openai/gpt-oss-20b'], 'keys' => 'console.groq.com/keys', 'note' => 'Has a free plan.'],
        'gemini' => ['name' => 'Google AI Studio (Gemini)', 'base_url' => 'https://generativelanguage.googleapis.com/v1beta/openai', 'models' => ['gemini-3.5-flash-lite', 'gemini-3.1-flash-lite'], 'keys' => 'aistudio.google.com/apikey', 'note' => 'Has a free tier. Google may use free-tier text to improve its products.'],
        'cerebras' => ['name' => 'Cerebras', 'base_url' => 'https://api.cerebras.ai/v1', 'models' => ['gpt-oss-120b', 'qwen-3.8-27b'], 'keys' => 'cloud.cerebras.ai', 'note' => 'Free trial.'],
        'mistral' => ['name' => 'Mistral', 'base_url' => 'https://api.mistral.ai/v1', 'models' => ['mistral-small-latest'], 'keys' => 'console.mistral.ai/api-keys', 'note' => 'Check on their site whether your plan is free.'],
        'together' => ['name' => 'Together AI', 'base_url' => 'https://api.together.ai/v1', 'models' => ['Prism-ML/Ternary-Bonsai-27B'], 'keys' => 'api.together.ai', 'note' => 'Mostly paid; the suggested model is listed as free.'],
    ];

    /** The preset an address belongs to, or 'other'. */
    public static function keyFor(?string $baseUrl): string
    {
        $host = parse_url((string) $baseUrl, PHP_URL_HOST);
        foreach (self::ALL as $key => $preset) {
            if ($host !== null && $host === parse_url($preset['base_url'], PHP_URL_HOST)) {
                return $key;
            }
        }

        return 'other';
    }
}
