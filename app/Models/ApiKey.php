<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ApiKey extends Model
{
    protected $fillable = [
        'name', 'key_prefix', 'key_hash', 'rate_limit_per_minute', 'is_active', 'last_used_at',
        'partner_code', 'website', 'contact_name', 'contact_email', 'about', 'status', 'widget_views',
    ];

    public const STATUSES = ['pending' => 'Waiting for you', 'active' => 'Active', 'declined' => 'Declined'];

    protected static function booted(): void
    {
        // Every partner gets a short public code for its widget and its visitors' enquiries. It is not a secret.
        static::creating(function (ApiKey $key) {
            $key->partner_code ??= Str::limit(Str::slug($key->name), 24, '').'-'.Str::lower(Str::random(4));
        });
    }

    /** What enquiries from this partner's visitors carry in "Came from". */
    public function ref(): string
    {
        return 'partner-'.$this->partner_code;
    }

    public function scopeLivePartner(Builder $query): Builder
    {
        return $query->where('status', 'active')->where('is_active', true);
    }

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
