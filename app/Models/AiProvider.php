<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One AI service the agent may ask (OpenAI-compatible chat format). The key is stored encrypted and is never shown in full again. */
class AiProvider extends Model
{
    protected $fillable = ['name', 'base_url', 'model', 'api_key', 'is_active', 'chat_only', 'paused_until', 'sort', 'last_ok_at', 'last_error', 'last_error_at'];

    protected $hidden = ['api_key'];

    protected function casts(): array
    {
        return ['api_key' => 'encrypted', 'is_active' => 'boolean', 'chat_only' => 'boolean', 'paused_until' => 'datetime', 'last_ok_at' => 'datetime', 'last_error_at' => 'datetime'];
    }

    /** Where the owner creates a key for this service, when it is one we know. */
    public function keyPage(): ?string
    {
        return match (parse_url((string) $this->base_url, PHP_URL_HOST)) {
            'api.groq.com' => 'console.groq.com/keys',
            'generativelanguage.googleapis.com' => 'aistudio.google.com/apikey',
            'openrouter.ai' => 'openrouter.ai/keys',
            default => null,
        };
    }

    /** The last four characters only, for recognising which key is saved. */
    public function maskedKey(): string
    {
        $key = (string) $this->api_key;

        return $key === '' ? '(none)' : '…'.substr($key, -4);
    }
}
