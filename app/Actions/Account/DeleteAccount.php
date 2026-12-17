<?php

namespace App\Actions\Account;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Right to erasure: removes the person, their host profile and listings (with photos and documents) and their API tokens.
 * Enquiries they sent stay with the hosts but are no longer linked to them (the database sets user_id to null).
 *
 * Interface: `(user)`. It deliberately does NOT sign anyone out: logging out saves the user again and would bring the deleted
 * row back, so callers must end the session first (the website does) or have no session at all (the API).
 */
class DeleteAccount
{
    public function __invoke(User $user): void
    {
        DB::transaction(function () use ($user) {
            $user->host?->islands()->get()->each->delete();
            $user->host?->delete();
            $user->tokens()->delete();
            $user->delete();
        });
    }
}
