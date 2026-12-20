<?php

namespace App\Actions\Account;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

/** Staff viewing a broker's host area. Never possible towards another staff account; every start is written to the activity log. */
class Impersonate
{
    public function start(User $staff, User $target): void
    {
        abort_unless($staff->hasAnyRole(['super_admin', 'admin']) && ! $target->hasAnyRole(['super_admin', 'admin']), 403);
        activity()->causedBy($staff)->performedOn($target)->log('viewed account as staff');
        session(['impersonator' => $staff->id]);
        session()->forget('password_hash_web');
        Auth::guard('web')->login($target);
    }

    public function stop(): bool
    {
        $staff = User::find(session()->pull('impersonator'));
        if (! $staff?->hasAnyRole(['super_admin', 'admin'])) {
            return false;
        }
        session()->forget('password_hash_web');
        Auth::guard('web')->login($staff);

        return true;
    }
}
