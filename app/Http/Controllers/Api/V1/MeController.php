<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\UserResource;
use App\Support\Currency;
use Illuminate\Http\Request;

class MeController extends Controller
{
    /** The signed-in user. */
    public function show(Request $request)
    {
        return new UserResource($request->user()->load('host'));
    }

    /** Update profile fields. */
    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:120', 'phone' => 'nullable|string|max:40', 'country' => 'nullable|exists:countries,code',
            'currency' => 'sometimes|in:'.implode(',', Currency::SUPPORTED), 'locale' => 'sometimes|in:'.implode(',', config('app.supported_locales')),
        ]);
        $request->user()->update($data);

        return new UserResource($request->user()->fresh('host'));
    }
}
