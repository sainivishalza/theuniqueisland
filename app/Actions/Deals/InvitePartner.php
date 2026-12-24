<?php

namespace App\Actions\Deals;

use App\Models\Provider;
use App\Models\User;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Gives a partner firm that the owner approved (published in the directory) a login to the partner area, and emails it a link to set
 * its password. Pressed by the owner in Admin; the firm only ever sees the deals the owner puts it on.
 */
class InvitePartner
{
    public function __invoke(Provider $provider): string
    {
        if (! $provider->is_published || ! filter_var($provider->email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Publish the firm and give it an email address first.');
        }
        $email = Str::lower($provider->email);
        $user = $provider->user ?? User::whereRaw('lower(email) = ?', [$email])->first();
        if ($user && $user->hasAnyRole(['super_admin', 'admin', 'moderator'])) {
            throw new RuntimeException('That email address belongs to a staff account. Use another address for the firm.');
        }
        if ($user && Provider::where('user_id', $user->id)->whereKeyNot($provider->id)->exists()) {
            throw new RuntimeException('That email address already belongs to another partner firm.');
        }
        $user ??= User::create(['name' => Str::limit($provider->name, 100, ''), 'email' => $email, 'password' => Str::password(32)]);
        $user->assignRole('partner');
        $provider->update(['user_id' => $user->id]);

        return Password::sendResetLink(['email' => $user->email]);
    }
}
