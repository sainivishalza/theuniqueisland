<?php

namespace App\Policies;

use App\Models\User;

/** Plans are managed by admins only. The default plan can be edited but never deleted. */
class PlanPolicy extends AdminPolicy
{
    public function delete(User $user, $model): bool
    {
        return $this->isAdmin($user) && ! $model->is_default;
    }
}
