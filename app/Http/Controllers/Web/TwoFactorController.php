<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\TwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/** Setting up an authenticator app, and the extra step at sign-in for people who did. */
class TwoFactorController extends Controller
{
    public function __construct(private TwoFactor $twoFactor) {}

    /** Called after the password (or Google) was accepted: park the sign-in until the code is entered. */
    public static function begin(Request $request, User $user, bool $remember): RedirectResponse
    {
        $request->session()->put('two_factor.login', ['id' => $user->id, 'remember' => $remember, 'at' => now()->timestamp]);

        return redirect()->route('two-factor');
    }

    // ---------- sign-in step ----------

    public function challenge(Request $request)
    {
        abort_unless($this->pending($request), 404);

        return view('auth.two-factor');
    }

    public function verify(Request $request)
    {
        $pending = $this->pending($request);
        abort_unless($pending, 404);

        $data = $request->validate(['code' => 'required|string|max:32']);
        $user = User::findOrFail($pending['id']);

        $ok = $this->twoFactor->verify($user, (string) $user->getAppAuthenticationSecret(), $data['code'])
            || $this->twoFactor->useRecoveryCode($user, $data['code']);

        if (! $ok) {
            return back()->withErrors(['code' => 'That code is not right or has already been used.']);
        }

        $request->session()->forget('two_factor.login');
        Auth::login($user, $pending['remember']);
        $request->session()->regenerate();

        return redirect()->intended('/');
    }

    /** @return array{id: int, remember: bool, at: int}|null  Valid for ten minutes after the password step. */
    private function pending(Request $request): ?array
    {
        $pending = $request->session()->get('two_factor.login');

        return $pending && now()->timestamp - $pending['at'] <= 600 ? $pending : null;
    }

    // ---------- settings page ----------

    public function show(Request $request)
    {
        $user = $request->user();
        $secret = $request->session()->get('two_factor.pending');

        return view('account.security', [
            'enabled' => $this->twoFactor->enabled($user),
            'secret' => $secret,
            'qr' => $secret ? $this->twoFactor->qrImage($user, $secret) : null,
            'recoveryLeft' => count((array) $user->getAppAuthenticationRecoveryCodes()),
        ]);
    }

    public function start(Request $request)
    {
        abort_if($this->twoFactor->enabled($request->user()), 409, 'Two-factor sign-in is already on.');
        $request->session()->put('two_factor.pending', $this->twoFactor->newSecret());

        return redirect()->route('security.show');
    }

    public function confirm(Request $request)
    {
        $secret = $request->session()->get('two_factor.pending');
        abort_unless($secret, 404);
        $data = $request->validate(['code' => 'required|string|max:12']);

        if (! $this->twoFactor->verify($request->user(), $secret, $data['code'])) {
            return back()->withErrors(['code' => 'That code is not right. Check the time on your phone and try the next code.']);
        }

        $codes = $this->twoFactor->newRecoveryCodes();
        $request->user()->saveAppAuthenticationSecret($secret);
        $request->user()->saveAppAuthenticationRecoveryCodes($codes);
        $request->session()->forget('two_factor.pending');

        // Shown once, right now. They are not displayed again.
        return redirect()->route('security.show')->with('recovery_codes', $codes);
    }

    public function disable(Request $request)
    {
        $user = $request->user();
        $data = $request->validate(['password' => 'required|string', 'code' => 'required|string|max:32']);

        if (! Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => 'That password is not right.']);
        }

        if (! $this->twoFactor->verify($user, (string) $user->getAppAuthenticationSecret(), $data['code']) && ! $this->twoFactor->useRecoveryCode($user, $data['code'])) {
            return back()->withErrors(['code' => 'That code is not right.']);
        }

        $user->saveAppAuthenticationSecret(null);
        $user->saveAppAuthenticationRecoveryCodes(null);

        return redirect()->route('security.show')->with('status', 'Two-factor sign-in is off.');
    }
}
