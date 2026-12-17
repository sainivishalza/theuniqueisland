<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Island;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, Island $island)
    {
        $user = $request->user();

        // Only guests whose enquiry the host marked completed may review, once per island.
        $eligible = $island->enquiries()->where('status', 'completed')
            ->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('email', $user->email))->exists();
        abort_unless($eligible, 403, 'You can review an island after your enquiry has been completed.');
        abort_if($island->reviews()->where('user_id', $user->id)->exists(), 409, 'You already reviewed this island.');

        $data = $request->validate(['rating' => 'required|integer|between:1,5', 'body' => 'nullable|string|max:2000']);
        $island->reviews()->create($data + ['user_id' => $user->id, 'status' => 'pending']);

        return back()->with('status', 'Thanks. Your review will appear once approved.');
    }
}
