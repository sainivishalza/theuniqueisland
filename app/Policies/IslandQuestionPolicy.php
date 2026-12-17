<?php

namespace App\Policies;

use App\Models\User;

/** Questions on listings: admins and moderators can look, hide and delete them. */
class IslandQuestionPolicy extends AdminPolicy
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

    public function delete(User $user, $model): bool
    {
        return $this->isStaff($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->isStaff($user);
    }
}
