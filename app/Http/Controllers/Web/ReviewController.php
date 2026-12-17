<?php

namespace App\Http\Controllers\Web;

use App\Actions\Reviews\SubmitReview;
use App\Http\Controllers\Controller;
use App\Models\Island;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, Island $island, SubmitReview $review)
    {
        // Not allowed? Stop before looking at the input, so strangers learn nothing about validation.
        $review->eligibility($island, $request->user())->orAbort();

        $data = $request->validate(['rating' => 'required|integer|between:1,5', 'body' => 'nullable|string|max:2000']);
        $review($island, $request->user(), $data);

        return back()->with('status', 'Thanks. Your review will appear once approved.');
    }
}
