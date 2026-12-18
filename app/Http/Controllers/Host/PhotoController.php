<?php

namespace App\Http\Controllers\Host;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** The signed-in host's own public photo. There is no host id in the address, so one host can never change another's. */
class PhotoController extends Controller
{
    public function store(Request $request)
    {
        $request->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=200,min_height=200']]);
        $request->user()->host->addMediaFromRequest('photo')->toMediaCollection('photo');

        return back()->with('status', 'Your photo is saved and now shows on your profile.');
    }

    public function destroy(Request $request)
    {
        $request->user()->host->clearMediaCollection('photo');

        return back()->with('status', 'Photo removed.');
    }
}
