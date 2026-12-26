<?php

namespace App\Models;

use App\Support\Agent\ProviderPresets;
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

    /** Puts a newly added service where the suggested order has it, leaving the order of the others as the owner dragged it. */
    public function placeByRank(): void
    {
        $rows = self::whereKeyNot($this->getKey())->orderBy('sort')->orderBy('id')->get();
        $at = $rows->search(fn (self $other) => ProviderPresets::rank($other->base_url) > ProviderPresets::rank($this->base_url));
        $rows->splice($at === false ? $rows->count() : $at, 0, [$this]);
        $rows->values()->each(fn (self $row, int $i) => $row->updateQuietly(['sort' => $i + 1]));
    }

    /** Where the owner creates a key for this service, when it is one we know. */
    public function keyPage(): ?string
    {
        return ProviderPresets::ALL[ProviderPresets::keyFor($this->base_url)]['keys'] ?? null;
    }

    /** The last four characters only, for recognising which key is saved. */
    public function maskedKey(): string
    {
        $key = (string) $this->api_key;

        return $key === '' ? '(none)' : '…'.substr($key, -4);
    }
}
