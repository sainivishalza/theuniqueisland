<?php

namespace App\Policies;

use App\Models\DocumentRequest;
use App\Models\User;

class DocumentRequestPolicy extends AdminPolicy
{
    /** The island's own host answers the request. */
    public function update(User $user, $model): bool
    {
        return $this->isAdmin($user) || $model->island?->host?->user_id === $user->id;
    }

    /** Only the person who asked may read, and only while access is open. */
    public function read(User $user, DocumentRequest $request): bool
    {
        return $request->user_id === $user->id && $request->open();
    }
}
