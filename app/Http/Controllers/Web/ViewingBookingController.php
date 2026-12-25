<?php

namespace App\Http\Controllers\Web;

use App\Actions\Deals\BookViewing;
use App\Http\Controllers\Controller;
use App\Models\Island;
use App\Rules\Turnstile;
use App\Support\Slots;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** "Book a video call or a visit" on an island page. The owner calls to confirm; nothing is paid or promised here. */
class ViewingBookingController extends Controller
{
    public function store(Request $request, string $slug, BookViewing $book): RedirectResponse
    {
        abort_unless(config('agent.viewing_on_island_page', true), 404);
        $island = Island::where('slug', $slug)->where('status', 'live')->firstOrFail();

        $data = $request->validate([
            'name' => 'required|string|max:120', 'email' => 'required|email|max:160', 'phone' => ['required', 'string', 'max:40', 'regex:/^[0-9+()\-\s.]{6,40}$/'],
            'mode' => 'required|in:video,visit', 'slot' => ['required', Rule::in(array_keys(Slots::open()))],
            'visit_on' => 'nullable|required_if:mode,visit|date|after:today|before:+1 year', 'note' => 'nullable|string|max:1000',
            'cf-turnstile-response' => [new Turnstile],
        ], ['slot.in' => __('That time was just taken. Please pick another.')]);
        unset($data['cf-turnstile-response']);

        $book($island, $data);

        return redirect()->to(route('islands.show', $island->slug).'#viewing')->with('viewing_status', __('Thank you. We will call you at the time you picked to confirm. Nothing is booked or paid yet.'));
    }
}
