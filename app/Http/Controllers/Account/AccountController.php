<?php

namespace App\Http\Controllers\Account;

use App\Actions\Account\DeleteAccount;
use App\Actions\Account\ExportAccountData;
use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Enquiry;
use App\Models\WantedPost;
use App\Settings\PanelSettings;
use App\Support\Currency;
use App\Support\Recommendations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AccountController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $panels = app(PanelSettings::class);

        return view('account.index', [
            'wanted' => $panels->buyer_wanted_posts ? WantedPost::whereRaw('lower(email) = ?', [Str::lower($user->email)])->whereIn('status', ['pending', 'approved', 'closed'])->latest()->limit(5)->get() : collect(),
            'favourites' => $user->favourites()->count(),
            'searches' => $user->savedSearches()->count(),
            'enquiries' => $user->enquiries()->count(),
            'recommended' => app(Recommendations::class)->for($user),
        ]);
    }

    /** The buyer found an island, so their island wanted post comes off the board. */
    public function closeWanted(Request $request, WantedPost $post)
    {
        abort_unless(strcasecmp($post->email, $request->user()->email) === 0 && app(PanelSettings::class)->buyer_wanted_posts, 404);
        $post->update(['status' => 'closed']);

        return back()->with('status', __('Your post is closed and no longer on the board.'));
    }

    /** A printable trip sheet for a renter's own request: the dates they asked for and how to get there. */
    public function trip(Request $request, Enquiry $enquiry)
    {
        abort_unless($enquiry->user_id === $request->user()->id && $enquiry->check_in && $enquiry->check_out, 404);

        return view('account.trip', ['enquiry' => $enquiry->load('island.country'), 'island' => $enquiry->island]);
    }

    public function enquiries(Request $request)
    {
        $enquiries = $request->user()->enquiries()->with(['island', 'deal', 'replies'])->latest()->paginate(15);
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
    public function export(Request $request, ExportAccountData $export)
    {
        $data = $export($request->user());

        return response()->streamDownload(
            fn () => print json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            'my-data-'.now()->format('Ymd').'.json',
            ['Content-Type' => 'application/json'],
        );
    }

    /** Right to erasure: removes the account, its host profile and listings, and detaches enquiries. */
    public function destroy(Request $request, DeleteAccount $delete)
    {
        $request->validate(['password' => 'required|current_password']);
        $user = $request->user();

        // Log out first: logging out re-saves the user (remember token), which would resurrect a deleted row.
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $delete($user);

        return redirect()->route('home')->with('status', 'Your account and personal data have been deleted.');
    }
}
