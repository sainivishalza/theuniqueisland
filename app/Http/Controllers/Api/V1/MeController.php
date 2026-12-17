<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Account\DeleteAccount;
use App\Actions\Account\ExportAccountData;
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

    /** Everything the site holds about you, as JSON (right of access and portability). */
    public function export(Request $request, ExportAccountData $export)
    {
        // Personal data: browsers and proxies must not keep a copy.
        return response()->json(['data' => $export($request->user())])->header('Cache-Control', 'no-store, private');
    }

    /**
     * Permanently delete your account, your host profile and listings, and all your tokens. Needs your password.
     * Accounts created with Google sign-in have no known password: set one first with POST /auth/forgot-password and /auth/reset-password.
     */
    public function destroy(Request $request, DeleteAccount $delete)
    {
        $request->validate(['password' => 'required|current_password']);

        $delete($request->user());

        return response()->noContent();
    }
}
