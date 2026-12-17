<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Support\Currency;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('account.index', [
            'favourites' => $user->favourites()->count(),
            'searches' => $user->savedSearches()->count(),
            'enquiries' => $user->enquiries()->count(),
        ]);
    }

    public function enquiries(Request $request)
    {
        $enquiries = $request->user()->enquiries()->with('island')->latest()->paginate(15);
        $reviewed = $request->user()->reviews()->pluck('island_id')->all();

        return view('account.enquiries', compact('enquiries', 'reviewed'));
    }

    public function profile(Request $request)
    {
        return view('account.profile', ['user' => $request->user(), 'countries' => Country::orderBy('name')->get(), 'currencies' => Currency::SUPPORTED]);
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'nullable|string|max:40',
            'country' => 'nullable|exists:countries,code',
            'currency' => 'required|in:'.implode(',', Currency::SUPPORTED),
            'locale' => 'required|in:'.implode(',', config('app.supported_locales')),
        ]);

        $request->user()->update($data);
        session(['currency' => $data['currency'], 'locale' => $data['locale']]);

        return back()->with('status', 'Profile updated.');
    }

    /** Right of access and portability: everything we hold about the user as one JSON download. */
    public function export(Request $request)
    {
        $user = $request->user();

        $data = [
            'exported_at' => now()->toIso8601String(),
            'profile' => $user->only(['name', 'email', 'phone', 'country', 'locale', 'currency', 'created_at']),
            'favourites' => $user->favourites()->get()->map(fn ($i) => ['slug' => $i->slug, 'title' => $i->getTranslation('title', 'en')])->values(),
            'saved_searches' => $user->savedSearches()->get(['name', 'filters', 'email_alerts', 'created_at']),
            'enquiries' => $user->enquiries()->with('island')->get()->map(fn ($e) => $e->only(['type', 'name', 'email', 'phone', 'message', 'check_in', 'check_out', 'guests', 'status', 'created_at']) + ['island' => $e->island?->slug]),
            'reviews' => $user->reviews()->with('island')->get()->map(fn ($r) => $r->only(['rating', 'body', 'status', 'created_at']) + ['island' => $r->island?->slug]),
            'host' => $user->host?->only(['display_name', 'company', 'licence_no', 'bio', 'status', 'plan', 'created_at']),
            'islands' => $user->host?->islands()->get()->map(fn ($i) => ['slug' => $i->slug, 'title' => $i->getTranslation('title', 'en'), 'status' => $i->status]) ?? [],
        ];

        return response()->streamDownload(
            fn () => print json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            'my-data-'.now()->format('Ymd').'.json',
            ['Content-Type' => 'application/json'],
        );
    }

    /** Right to erasure: removes the account, its host profile and listings, and detaches enquiries. */
    public function destroy(Request $request)
    {
        $request->validate(['password' => 'required|current_password']);
        $user = $request->user();

        // Log out first: logging out re-saves the user (remember token), which would resurrect a deleted row.
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        DB::transaction(function () use ($user) {
            $user->host?->islands()->get()->each->delete();
            $user->host?->delete();
            $user->tokens()->delete();
            $user->delete();
        });

        return redirect()->route('home')->with('status', 'Your account and personal data have been deleted.');
    }
}
