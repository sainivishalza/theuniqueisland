<?php

namespace App\Http\Controllers\Host;

use App\Actions\Islands\ChangeIslandStatus;
use App\Actions\Islands\IllegalStatusChange;
use App\Http\Controllers\Controller;
use App\Models\Island;

/** The "Renew my listing" button in the expiry reminder: a signed link that renews without signing in. Renewing only extends the owner's own listing. */
class RenewLinkController extends Controller
{
    public function __invoke(Island $island, ChangeIslandStatus $changeStatus)
    {
        try {
            $changeStatus->host($island, 'renew');
        } catch (IllegalStatusChange $e) {
            return view('pages.message', ['title' => 'Could not renew', 'message' => $e->getMessage()]);
        }

        return view('pages.message', ['title' => 'Listing renewed', 'message' => 'Thank you. '.$island->getTranslation('title', 'en').' stays online until '.$island->fresh()->expires_at->toFormattedDateString().'.']);
    }
}
