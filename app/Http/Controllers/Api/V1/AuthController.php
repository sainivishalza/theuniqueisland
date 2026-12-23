<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\UserResource;
use App\Models\User;
use App\Support\TwoFactor;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    /** Create an account and receive an API token. */
    public function register(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:120', 'email' => 'required|email|max:160|unique:users', 'password' => ['required', 'confirmed', PasswordRule::defaults()], 'device_name' => 'nullable|string|max:60']);

        $user = User::create(collect($data)->only('name', 'email', 'password')->all());
        $user->assignRole('user');

        return $this->tokenResponse($user, $data['device_name'] ?? 'api', 201);
    }

    /** Exchange email and password for an API token. */
    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string', 'device_name' => 'nullable|string|max:60']);

        if (! Auth::validate(['email' => $data['email'], 'password' => $data['password']])) {
            throw ValidationException::withMessages(['email' => ['These credentials do not match our records.']]);
        }

        $user = User::where('email', $data['email'])->firstOrFail();
        $this->checkTwoFactor($request, $user);

        return $this->tokenResponse($user, $data['device_name'] ?? 'api');
    }

    /** Revoke the token used for this request. */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    /** Email a password reset link. Always answers the same, so addresses cannot be probed. */
    public function forgot(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        Password::sendResetLink($request->only('email'));

        return response()->json(['message' => 'If that email is registered, a reset link is on its way.']);
    }

    /** Set a new password using the emailed token. */
    public function reset(Request $request)
    {
        $data = $request->validate(['token' => 'required', 'email' => 'required|email', 'password' => ['required', 'confirmed', PasswordRule::defaults()]]);

        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            $user->tokens()->delete();
            event(new PasswordReset($user));
        });

        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages(['email' => [__($status)]]);
        }

        return response()->json(['message' => 'Password updated.']);
    }

    /** Sign in with a Google access token obtained by your app. Only available when Google credentials are configured. */
    public function social(Request $request)
    {
        $data = $request->validate(['provider' => 'required|in:google', 'access_token' => 'required|string', 'device_name' => 'nullable|string|max:60']);
        abort_unless(config('services.google.client_id'), 404, 'Social login is not configured.');

        try {
            // A token is only accepted when Google issued it to this site, not to some other app.
            $info = Http::timeout(10)->get('https://oauth2.googleapis.com/tokeninfo', ['access_token' => $data['access_token']])->throw()->json();
            abort_unless(($info['aud'] ?? null) === config('services.google.client_id') && filter_var($info['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN), 401);
            $social = Socialite::driver($data['provider'])->stateless()->userFromToken($data['access_token']);
        } catch (\Throwable) {
            throw ValidationException::withMessages(['access_token' => ['The token could not be verified.']]);
        }

        $user = User::firstOrCreate(['email' => $social->getEmail()], ['name' => $social->getName() ?: $social->getEmail(), 'password' => Str::password(32)]);
        if ($user->wasRecentlyCreated) {
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole('user');
        }
        $this->checkTwoFactor($request, $user);

        return $this->tokenResponse($user, $data['device_name'] ?? 'api');
    }

    /** Accounts with two-factor sign-in must send a current code or an unused recovery code as `code`. */
    private function checkTwoFactor(Request $request, User $user): void
    {
        $secret = (string) $user->getAppAuthenticationSecret();
        if ($secret === '') {
            return;
        }

        $code = (string) ($request->validate(['code' => 'nullable|string|max:32'])['code'] ?? '');
        $twoFactor = app(TwoFactor::class);

        if ($code === '' || ! ($twoFactor->verify($user, $secret, $code) || $twoFactor->useRecoveryCode($user, $code))) {
            throw ValidationException::withMessages(['code' => ['Send the current two-factor code in the "code" field.']]);
        }
    }

    private function tokenResponse(User $user, string $device, int $status = 200)
    {
        return response()->json(['token' => $user->createToken($device)->plainTextToken, 'user' => new UserResource($user->load('host'))], $status);
    }
}
