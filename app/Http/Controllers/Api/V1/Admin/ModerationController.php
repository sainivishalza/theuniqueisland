<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Hosts\ReviewHostApplication;
use App\Actions\Islands\ChangeIslandStatus;
use App\Actions\Islands\IllegalStatusChange;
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
        $this->moderate(fn () => $changeStatus->approve($island));

        return new IslandResource($island->fresh(['country', 'host', 'media']));
    }

    public function rejectIsland(Island $island, ChangeIslandStatus $changeStatus)
    {
        $this->moderate(fn () => $changeStatus->reject($island));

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

    /** Turns a refused status change into a 409. */
    private function moderate(callable $change): void
    {
        try {
            $change();
        } catch (IllegalStatusChange $e) {
            abort(409, $e->getMessage());
        }
    }
}
