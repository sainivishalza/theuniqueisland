<?php

namespace App\Http\Controllers\Admin;

use App\Filament\Pages\ManageMeta;
use App\Http\Controllers\Controller;
use App\Support\Channels\Meta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** "Connect with Facebook": sends the owner to Meta's own sign-in, and takes the answer back. The site never sees a Meta password. */
class MetaConnectController extends Controller
{
    public function redirect(Request $request, Meta $meta): RedirectResponse
    {
        abort_if(blank($meta->settings()->app_id) || blank($meta->settings()->app_secret), 422, 'Enter the App ID and App secret first.');
        $state = Str::random(40);
        $request->session()->put('meta_oauth_state', $state);

        return redirect()->away($meta->authorizeUrl($state, route('admin.meta.callback')));
    }

    public function callback(Request $request, Meta $meta): RedirectResponse
    {
        $state = (string) $request->session()->pull('meta_oauth_state', '');
        abort_unless($state !== '' && hash_equals($state, (string) $request->query('state')), 403, 'This sign-in link has expired. Press Connect with Facebook again.');
        if ($request->filled('error') || ! $request->filled('code')) {
            return redirect(ManageMeta::getUrl())->with('meta_status', 'Facebook was not connected: '.Str::limit((string) $request->query('error_description', 'you cancelled'), 120));
        }
        try {
            $meta->connect((string) $request->query('code'), route('admin.meta.callback'));
        } catch (\Throwable $e) {
            report($e);

            return redirect(ManageMeta::getUrl())->with('meta_status', 'Facebook was not connected. Check the App ID and App secret, then try again.');
        }
        $pages = $meta->pages();
        if (count($pages) === 1) {
            $meta->selectPage((string) array_key_first($pages));
        }

        return redirect(ManageMeta::getUrl())->with('meta_status', count($pages) === 1 ? 'Connected.' : 'Connected. Now choose your Page.');
    }
}
