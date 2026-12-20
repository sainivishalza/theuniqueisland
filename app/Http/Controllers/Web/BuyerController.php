<?php

namespace App\Http\Controllers\Web;

use App\Actions\Mail\ReceiveUpload;
use App\Http\Controllers\Controller;
use App\Models\Deal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

/** A buyer's private page, reached only through a signed link from our team. */
class BuyerController extends Controller
{
    public function show(Deal $deal): View
    {
        $link = fn (string $name) => URL::temporarySignedRoute($name, now()->addDays(60), ['deal' => $deal->id]);

        return view('broker.deal', ['deal' => $deal->load('island'), 'checklistUrl' => $link('deal.checklist'), 'uploadUrl' => $link('deal.upload')]);
    }

    public function checklist(Request $request, Deal $deal): RedirectResponse
    {
        $done = $request->validate(['done' => ['nullable', 'array'], 'done.*' => ['in:'.implode(',', array_keys(Deal::CHECKLIST))]])['done'] ?? [];
        $deal->update(['checklist' => array_values($done)]);

        return $this->back($deal, __('Saved.'));
    }

    public function upload(Request $request, ReceiveUpload $receive, Deal $deal): RedirectResponse
    {
        $request->validate(ReceiveUpload::RULES);
        $receive($request->file('files'), (string) $deal->buyer_email, $deal->buyer_name);

        return $this->back($deal, __('Thank you. We received your files.'));
    }

    private function back(Deal $deal, string $message): RedirectResponse
    {
        return redirect()->to(URL::temporarySignedRoute('deal.status', now()->addDays(60), ['deal' => $deal->id]))->with('status', $message);
    }
}
