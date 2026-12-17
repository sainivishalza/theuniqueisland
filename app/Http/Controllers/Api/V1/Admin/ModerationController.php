<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\HostResource;
use App\Http\Resources\V1\IslandResource;
use App\Models\Host;
use App\Models\Island;
use App\Notifications\HostApproved;
use Illuminate\Http\Request;

class ModerationController extends Controller
{
    /** Islands awaiting review (or any status via ?status=). */
    public function islands(Request $request)
    {
        return IslandResource::collection(Island::where('status', $request->query('status', 'pending'))->with(['country', 'host', 'media'])->latest()->paginate(20));
    }

    public function approveIsland(Island $island)
    {
        abort_unless($island->status === 'pending', 409, 'Only pending listings can be approved.');
        $island->update(['status' => 'live', 'published_at' => now()]);

        return new IslandResource($island->fresh(['country', 'host', 'media']));
    }

    public function rejectIsland(Island $island)
    {
        abort_unless($island->status === 'pending', 409, 'Only pending listings can be rejected.');
        $island->update(['status' => 'rejected']);

        return new IslandResource($island->fresh(['country', 'host', 'media']));
    }

    /** Host applications. */
    public function hosts(Request $request)
    {
        return HostResource::collection(Host::where('status', $request->query('status', 'pending'))->latest()->paginate(20));
    }

    public function approveHost(Host $host)
    {
        $host->update(['status' => 'approved', 'verified_at' => $host->verified_at ?? now()]);
        $host->user->assignRole('host');
        $host->user->notify(new HostApproved);

        return new HostResource($host);
    }

    public function rejectHost(Host $host)
    {
        $host->update(['status' => 'rejected']);

        return new HostResource($host);
    }
}
