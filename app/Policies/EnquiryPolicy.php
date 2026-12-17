<?php

namespace App\Policies;

use App\Models\User;

class EnquiryPolicy extends AdminPolicy
{
    private function ownsIsland(User $user, $enquiry): bool
    {
        return $user->host !== null && $enquiry->island?->host_id === $user->host->id;
    }

    public function view(User $user, $model): bool
    {
        return $this->isAdmin($user) || $this->ownsIsland($user, $model);
    }

    public function update(User $user, $model): bool
    {
        return $this->isAdmin($user) || $this->ownsIsland($user, $model);
    }
}
