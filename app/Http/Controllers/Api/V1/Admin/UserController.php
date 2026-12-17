<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\UserResource;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /** Search users by name or email. */
    public function index(Request $request)
    {
        $q = User::with('host')->latest();
        if ($term = $request->query('q')) {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"));
        }

        return UserResource::collection($q->paginate(25));
    }

    public function show(User $user)
    {
        return new UserResource($user->load('host'));
    }
}
