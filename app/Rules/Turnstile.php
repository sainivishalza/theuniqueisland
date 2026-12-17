<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;

/** Cloudflare Turnstile check. A no-op unless TURNSTILE_SECRET is set, so local dev and tests need no keys. */
class Turnstile implements ValidationRule
{
    /** Run even when the field is missing, otherwise bots could simply omit it. */
    public bool $implicit = true;

    public static function enabled(): bool
    {
        return filled(config('services.turnstile.secret'));
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::enabled()) {
            return;
        }

        $ok = is_string($value) && $value !== '' && Http::asForm()->timeout(5)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
            'secret' => config('services.turnstile.secret'), 'response' => $value, 'remoteip' => request()->ip(),
        ])->json('success') === true;

        if (! $ok) {
            $fail('Please confirm you are not a robot and try again.');
        }
    }
}
