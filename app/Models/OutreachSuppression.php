<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** An address or domain that asked not to be written to, or bounced. No invitation or follow-up ever goes to it. */
class OutreachSuppression extends Model
{
    public const REASONS = ['declined' => 'Said no thanks', 'bounced' => 'Address bounced', 'manual' => 'Added by you'];

    protected $fillable = ['email', 'domain', 'reason'];

    public static function blocks(?string $email): bool
    {
        $email = Str::lower(trim((string) $email));
        if ($email === '') {
            return false;
        }
        $domain = Str::after($email, '@');

        return self::where('email', $email)->orWhere('domain', $domain)->exists();
    }

    public static function addEmail(?string $email, string $reason): void
    {
        $email = Str::lower(trim((string) $email));
        if ($email !== '' && str_contains($email, '@')) {
            self::firstOrCreate(['email' => $email], ['reason' => $reason]);
        }
    }

    public static function addDomain(?string $domain, string $reason): void
    {
        $domain = Str::lower(trim((string) $domain));
        if ($domain !== '' && ! self::where('domain', $domain)->exists()) {
            self::create(['domain' => $domain, 'reason' => $reason]);
        }
    }
}
