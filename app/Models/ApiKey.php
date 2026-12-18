<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ApiKey extends Model
{
    protected $fillable = [
        'name', 'key_prefix', 'key_hash', 'rate_limit_per_minute', 'is_active', 'last_used_at',
    ];

    protected $hidden = ['key_hash'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'last_used_at' => 'datetime'];
    }

    /** @return array{0: string, 1: array<string, string>} plaintext key and the columns to store */
    public static function generate(): array
    {
        $plain = 'tui_'.Str::random(40);

        return [$plain, ['key_prefix' => substr($plain, 0, 8), 'key_hash' => hash('sha256', $plain)]];
    }

    public static function findByPlaintext(string $plain): ?self
    {
        return static::where('key_hash', hash('sha256', $plain))->where('is_active', true)->first();
    }
}
