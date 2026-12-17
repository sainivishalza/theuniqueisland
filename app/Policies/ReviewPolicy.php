<?php

namespace App\Policies;

use App\Models\User;

/** Moderators may look at and edit (approve, reject, hide) but not create or delete: that stays with admins. */
class ReviewPolicy extends AdminPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isStaff($user);
    }

    public function view(User $user, $model): bool
    {
        return $this->isStaff($user);
    }

    public function update(User $user, $model): bool
    {
        return $this->isStaff($user);
    }
}
