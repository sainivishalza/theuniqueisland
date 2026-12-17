<?php

namespace App\Policies;

use App\Models\User;

/**
 * Default policy: admins manage everything, everyone else is denied.
 * Model policies extend this and open up only what their role needs.
 */
class AdminPolicy
{
    protected function isAdmin(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'admin']);
    }

    /** Admins and moderators: the people who review listings, hosts, reviews and enquiries. Everything else stays admin-only. */
    protected function isStaff(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'admin', 'moderator']);
    }

    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function view(User $user, $model): bool
    {
        return $this->isAdmin($user);
    }

    public function create(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function update(User $user, $model): bool
    {
        return $this->isAdmin($user);
    }

    public function delete(User $user, $model): bool
    {
        return $this->isAdmin($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->isAdmin($user);
    }
}
