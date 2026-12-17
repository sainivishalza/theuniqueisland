<?php

namespace App\Actions\Hosts;

use App\Models\Host;
use App\Notifications\HostApproved;

/**
 * Deciding on a host application. Approving grants the `host` role, marks the host verified and emails them (once: approving an
 * already approved host does nothing). Used by the admin panel and the admin API.
 */
class ReviewHostApplication
{
    public function approve(Host $host): Host
    {
        if ($host->status === 'approved') {
            return $host;
        }

        $host->update(['status' => 'approved', 'verified_at' => $host->verified_at ?? now()]);
        $host->user->assignRole('host');
        $host->user->notify(new HostApproved);

        return $host;
    }

    public function reject(Host $host): Host
    {
        if ($host->status !== 'rejected') {
            $host->update(['status' => 'rejected']);
        }

        return $host;
    }
}
