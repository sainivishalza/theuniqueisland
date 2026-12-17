<?php

namespace App\Policies;

use App\Models\User;

class EnquiryPolicy extends AdminPolicy
{
    private function ownsIsland(User $user, $enquiry): bool
    {
        return $user->host !== null && $enquiry->island?->host_id === $user->host->id;
    }

    public function viewAny(User $user): bool
    {
        return $this->isStaff($user) || $user->host !== null;
    }

    public function view(User $user, $model): bool
    {
        return $this->isStaff($user) || $this->hostMaySee($user, $model);
    }

    public function update(User $user, $model): bool
    {
        return $this->isStaff($user) || $this->hostMaySee($user, $model);
    }

    /** The owning host, but never for a report about their listing or a message held by the scam screen. */
    private function hostMaySee(User $user, $enquiry): bool
    {
        return $this->ownsIsland($user, $enquiry) && $enquiry->type !== 'report' && $enquiry->status !== 'flagged';
    }
}
