<?php

namespace App\Policies;

use App\Models\Island;
use App\Models\User;

class IslandPolicy extends AdminPolicy
{
    private function owns(User $user, Island $island): bool
    {
        return $user->host !== null && $island->host_id === $user->host->id;
    }

    public function viewAny(User $user): bool
    {
        return $this->isStaff($user) || $user->hasRole('host');
    }

    public function view(User $user, $model): bool
    {
        return $this->isStaff($user) || $this->owns($user, $model);
    }

    public function create(User $user): bool
    {
        return $this->isAdmin($user) || $user->hasRole('host');
    }

    public function update(User $user, $model): bool
    {
        return $this->isStaff($user) || $this->owns($user, $model);
    }

    public function delete(User $user, $model): bool
    {
        return $this->isAdmin($user) || $this->owns($user, $model);
    }
}
