<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

/** Google login. Routes exist only when GOOGLE_CLIENT_ID is configured. */
class SocialAuthController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback()
    {
        $google = Socialite::driver('google')->user();

        $user = User::firstOrCreate(
            ['email' => $google->getEmail()],
            ['name' => $google->getName() ?: $google->getEmail(), 'password' => Str::password(32)],
        );

        if ($user->wasRecentlyCreated) {
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole('user');
        }

        if ($user->getAppAuthenticationSecret()) {
            return TwoFactorController::begin(request(), $user, true);
        }

        Auth::login($user, true);

        return redirect()->intended('/');
    }
}
