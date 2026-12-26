<?php

namespace App\Support\Agent;

/**
 * Well-known AI services that speak the OpenAI chat format, for the admin's Company list. Listed in the order they are best tried:
 * free plans first, then the ones that run on credits or cost money. Model names change often, so the box stays editable.
 */
class ProviderPresets
{
    public const ALL = [
        'gemini' => ['name' => 'Google AI Studio (Gemini)', 'base_url' => 'https://generativelanguage.googleapis.com/v1beta/openai', 'models' => ['gemini-3.8-flash', 'gemini-3.5-flash-lite', 'gemini-3.6-flash'], 'keys' => 'aistudio.google.com/apikey', 'note' => 'Has a free plan.'],
        'groq' => ['name' => 'Groq', 'base_url' => 'https://api.groq.com/openai/v1', 'models' => ['openai/gpt-oss-120b', 'qwen/qwen3.8-27b', 'openai/gpt-oss-20b'], 'keys' => 'console.groq.com/keys', 'note' => 'Has a free plan.'],
        'openrouter' => ['name' => 'OpenRouter', 'base_url' => 'https://openrouter.ai/api/v1', 'models' => ['google/gemma-4-26b-a4b-it:free', 'z-ai/glm-5.3:free', 'nvidia/nemotron-3-ultra-550b-a55b:free', 'openrouter/free'], 'keys' => 'openrouter.ai/keys', 'note' => 'Free models: 50 requests a day, 1000 after buying 10 credits.'],
        'cloudflare' => ['name' => 'Cloudflare Workers AI', 'base_url' => 'https://api.cloudflare.com/client/v4/accounts/{ACCOUNT_ID}/ai/v1', 'models' => ['@cf/openai/gpt-oss-120b', '@cf/meta/llama-3.3-70b-instruct-fp8-fast', '@cf/google/gemma-4-26b-a4b-it'], 'keys' => 'dash.cloudflare.com (AI, Workers AI)', 'note' => 'Has a free daily allowance. Needs your Account ID too.'],
        'sambanova' => ['name' => 'SambaNova', 'base_url' => 'https://api.sambanova.ai/v1', 'models' => ['gpt-oss-120b', 'gemma-4-31B-it'], 'keys' => 'cloud.sambanova.ai', 'note' => 'Has a free plan.'],
        'nvidia' => ['name' => 'NVIDIA NIM', 'base_url' => 'https://integrate.api.nvidia.com/v1', 'models' => ['nvidia/nemotron-3-ultra-550b-a55b'], 'keys' => 'build.nvidia.com', 'note' => 'Free for trying out.'],
        'zai' => ['name' => 'Z.ai', 'base_url' => 'https://api.z.ai/api/paas/v4', 'models' => ['glm-4.7-flash', 'glm-4.5-flash', 'glm-5.3-flash'], 'keys' => 'z.ai', 'note' => 'Has free models.'],
        'cohere' => ['name' => 'Cohere', 'base_url' => 'https://api.cohere.ai/compatibility/v1', 'models' => ['command-a-plus-05-2026'], 'keys' => 'dashboard.cohere.com/api-keys', 'note' => 'Free trial key.'],
        'vaaya' => ['name' => 'Vaaya', 'base_url' => 'https://vaaya.ai/api/llm/v1', 'models' => [], 'keys' => 'vaaya.ai', 'note' => 'Type the model name they give you.'],
        'alibaba' => ['name' => 'Alibaba Qwen (Singapore)', 'base_url' => 'https://dashscope-intl.aliyuncs.com/compatible-mode/v1', 'models' => ['qwen3.8-max', 'qwen4-max', 'qwen-plus-2025-01-25'], 'keys' => 'alibabacloud.com (Model Studio)', 'note' => 'Runs on credits, not free for good.'],
        'scaleway' => ['name' => 'Scaleway', 'base_url' => 'https://api.scaleway.ai/v1', 'models' => ['mistral-small-3.2-24b-instruct-2506'], 'keys' => 'console.scaleway.com', 'note' => 'Runs on credits, not free for good.'],
        'cerebras' => ['name' => 'Cerebras', 'base_url' => 'https://api.cerebras.ai/v1', 'models' => ['gpt-oss-120b', 'qwen-3.8-27b'], 'keys' => 'cloud.cerebras.ai', 'note' => 'Paid.'],
        'mistral' => ['name' => 'Mistral', 'base_url' => 'https://api.mistral.ai/v1', 'models' => ['mistral-small-latest'], 'keys' => 'console.mistral.ai/api-keys', 'note' => 'Paid.'],
        'together' => ['name' => 'Together AI', 'base_url' => 'https://api.together.ai/v1', 'models' => ['Prism-ML/Ternary-Bonsai-27B'], 'keys' => 'api.together.ai', 'note' => 'Paid.'],
    ];

    /** The preset an address belongs to, or 'other'. */
    public static function keyFor(?string $baseUrl): string
    {
        // Cloudflare's address holds the owner's account ID, so only the host is compared.
        $host = preg_match('~^https://([^/]+)~', (string) $baseUrl, $found) ? $found[1] : null;
        foreach (self::ALL as $key => $preset) {
            if ($host !== null && $host === parse_url(str_replace('{ACCOUNT_ID}', 'x', $preset['base_url']), PHP_URL_HOST)) {
                return $key;
            }
        }

        return 'other';
    }

    /** Where a service comes in the suggested order; one we do not know goes after all we do. */
    public static function rank(?string $baseUrl): int
    {
        $at = array_search(self::keyFor($baseUrl), array_keys(self::ALL), true);

        return $at === false ? count(self::ALL) : $at;
    }
}
