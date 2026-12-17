<?php

namespace App\Support;

use App\Models\User;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\Cache;
use PragmaRX\Google2FA\Google2FA;

/**
 * Authenticator-app (TOTP) codes for signing in: the same secret and recovery-code columns the admin panel uses, so one setup covers both.
 *
 * Interface: `newSecret()`, `qrImage(user, secret)` (a data: image for an <img>), `verify(user, secret, code)`, `newRecoveryCodes()`, `useRecoveryCode(user, code)`.
 * `verify` accepts a code once: the same code cannot be replayed within its window (recent codes are remembered for three minutes).
 */
class TwoFactor
{
    public function __construct(private Google2FA $totp) {}

    public function newSecret(): string
    {
        return $this->totp->generateSecretKey();
    }

    public function qrImage(User $user, string $secret): string
    {
        $url = $this->totp->getQRCodeUrl(config('app.name'), $user->email, $secret);

        return (new QRCode(new QROptions(['outputType' => QROutputInterface::MARKUP_SVG, 'outputBase64' => true, 'addQuietzone' => true])))->render($url);
    }

    public function verify(User $user, string $secret, string $code): bool
    {
        $code = preg_replace('/\D/', '', $code);
        $key = 'twofactor.used.'.$user->id;

        // A code is valid for about a minute and a half; remember the ones already used so they cannot be replayed.
        if (strlen($code) !== 6 || in_array($code, (array) Cache::get($key, []), true) || ! $this->totp->verifyKey($secret, $code, 1)) {
            return false;
        }

        Cache::put($key, [...(array) Cache::get($key, []), $code], now()->addMinutes(3));

        return true;
    }

    /** @return array<int, string> */
    public function newRecoveryCodes(): array
    {
        return collect(range(1, 8))->map(fn () => strtolower(bin2hex(random_bytes(3)).'-'.bin2hex(random_bytes(3))))->all();
    }

    /** A recovery code works once: it is removed when used. */
    public function useRecoveryCode(User $user, string $code): bool
    {
        $codes = (array) $user->getAppAuthenticationRecoveryCodes();
        $code = strtolower(trim($code));

        foreach ($codes as $i => $stored) {
            if (hash_equals((string) $stored, $code)) {
                unset($codes[$i]);
                $user->saveAppAuthenticationRecoveryCodes(array_values($codes));

                return true;
            }
        }

        return false;
    }

    public function enabled(User $user): bool
    {
        return filled($user->getAppAuthenticationSecret());
    }
}
