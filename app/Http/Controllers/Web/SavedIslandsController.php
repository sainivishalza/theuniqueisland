<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Mail\IslandList;
use App\Models\Island;
use App\Rules\Turnstile;
use App\Settings\PanelSettings;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

/** Islands a visitor picked without an account: the list is in the address or their browser, never stored here. */
class SavedIslandsController extends Controller
{
    private const RULES = ['i' => 'nullable|array|max:20', 'i.*' => 'string|max:190'];

    public function show(Request $request)
    {
        return view('islands.saved', ['islands' => $this->chosen($request->validate(self::RULES)['i'] ?? [])]);
    }

    public function email(Request $request)
    {
        abort_unless(app(PanelSettings::class)->email_islands, 404);
        $data = $request->validate(self::RULES + ['email' => 'required|email:rfc|max:190', 'cf-turnstile-response' => [new Turnstile]]);
        $islands = $this->chosen($data['i'] ?? []);

        // At most one an hour to each address, so the form cannot be used to flood anybody.
        if ($islands->isNotEmpty() && Cache::add('island-list:'.sha1(strtolower($data['email'])), true, now()->addHour())) {
            Mail::to($data['email'])->queue(new IslandList($islands->pluck('id')->all()));
        }

        return back()->with('status', __('Sent. Check your inbox in a few minutes.'));
    }

    /**
     * @param  array<int, string>  $slugs
     * @return Collection<int, Island>
     */
    private function chosen(array $slugs): Collection
    {
        return Island::live()->where('is_private', false)->whereIn('slug', $slugs)->forCards()->with(['country', 'media'])->get();
    }
}
