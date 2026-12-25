<?php

/*
 * The AI sales agent. It writes replies to buyers, brokers and visitors; a person approves every email before it goes.
 * Nothing runs until AGENT_ENABLED=true and at least one AI provider below has a key, a base URL and a model.
 *
 * Providers speak the OpenAI-compatible chat format, so any such service works (OpenRouter, NVIDIA, a paid one later).
 * They are tried in the order of AGENT_PROVIDERS: when one refuses, is over its limit or gives no usable answer, the next one is asked.
 * Free tiers have daily limits, and some providers log prompts or use them for training: the agent never sends email addresses or phone numbers.
 */
return [
    'enabled' => (bool) env('AGENT_ENABLED', false),

    /** Provider names in the order they are tried. */
    'order' => array_values(array_filter(array_map('trim', explode(',', (string) env('AGENT_PROVIDERS', 'openrouter,nvidia,custom'))))),

    'providers' => [
        'openrouter' => ['url' => env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'), 'key' => env('OPENROUTER_API_KEY'), 'model' => env('OPENROUTER_MODEL', 'openrouter/free')],
        'nvidia' => ['url' => env('NVIDIA_BASE_URL', 'https://integrate.api.nvidia.com/v1'), 'key' => env('NVIDIA_API_KEY'), 'model' => env('NVIDIA_MODEL', 'deepseek-ai/deepseek-v4.1-flash')],
        // Any other OpenAI-compatible service.
        'custom' => ['url' => env('AGENT_CUSTOM_BASE_URL'), 'key' => env('AGENT_CUSTOM_API_KEY'), 'model' => env('AGENT_CUSTOM_MODEL')],
    ],

    /** Seconds to wait for one provider before trying the next. */
    'timeout' => (int) env('AGENT_TIMEOUT', 60),

    /** Who hears that a deal needs a person. Empty means the contact address in Site settings. */
    'alert_email' => env('AGENT_ALERT_EMAIL'),

    /** The chat box on the public site. Its answers go out straight away, so it only gives facts and hands everything else on. */
    'chat_enabled' => (bool) env('AGENT_CHAT_ENABLED', false),

    /** Most visitor messages in one chat, and per visitor per day. */
    'chat_max_messages' => 12,
    'chat_daily_limit' => 30,

    /** Whether the agent may also hand a conversation over when it judges that a real person should take it from here. */
    'handoff_on_judgement' => true,

    /** Whether answers to public questions wait for the owner's approval before they are shown. */
    'qa_needs_approval' => true,

    /** Whether the agent drafts invitations each morning. */
    'outreach_enabled' => true,

    /** Most invitations and follow-ups sent in one day (each one is still sent by a person). */
    'outreach_per_day' => (int) env('AGENT_OUTREACH_PER_DAY', 20),

    /** How many messages one run drafts at most. Free tiers allow few requests a day. */
    'batch' => (int) env('AGENT_BATCH', 5),

    // Extra helpers (Admin, System, AI agent settings). Each only writes drafts or notes for a person; none sends by itself.
    'spam_filter' => true,
    'learn_from_edits' => true,
    'match_buyers' => true,
    'quiet_followup' => true,
    'quiet_after_days' => 7,
    'viewing_booking' => true,
    'daily_summary' => true,
    'quiet_followup_auto' => true,
    'hot_buyer_alerts' => true,
    'sold_alternatives' => true,
    'hot_buyer_min_score' => 3,
    'viewing_on_island_page' => true,
    'monthly_newsletter' => true,
    'summary_timezone' => env('AGENT_SUMMARY_TIMEZONE', 'Asia/Kolkata'),
];
