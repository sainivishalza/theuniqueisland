<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Hosts\ReviewHostApplication;
use App\Actions\Islands\ChangeIslandStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\HostResource;
use App\Http\Resources\V1\IslandResource;
use App\Models\Host;
use App\Models\Island;
use Illuminate\Http\Request;

class ModerationController extends Controller
{
    /** Islands awaiting review (or any status via ?status=). */
    public function islands(Request $request)
    {
        return IslandResource::collection(Island::where('status', $request->query('status', 'pending'))->with(['country', 'host', 'media'])->latest()->paginate(20));
    }

    public function approveIsland(Island $island, ChangeIslandStatus $changeStatus)
    {
        $changeStatus->approve($island);

        return new IslandResource($island->fresh(['country', 'host', 'media']));
    }

    /** Reject a pending listing. The `reason` is emailed to the host and shown on their dashboard. */
    public function rejectIsland(Request $request, Island $island, ChangeIslandStatus $changeStatus)
    {
        $changeStatus->reject($island, $request->validate(['reason' => 'required|string|min:5|max:1000'])['reason']);

        return new IslandResource($island->fresh(['country', 'host', 'media']));
    }

    /** Host applications. */
    public function hosts(Request $request)
    {
        return HostResource::collection(Host::where('status', $request->query('status', 'pending'))->latest()->paginate(20));
    }

    public function approveHost(Host $host, ReviewHostApplication $applications)
    {
        return new HostResource($applications->approve($host));
    }

    public function rejectHost(Host $host, ReviewHostApplication $applications)
    {
        return new HostResource($applications->reject($host));
    }
}
