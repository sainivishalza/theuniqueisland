<?php

namespace App\Http\Controllers\Host;

use App\Actions\Enquiries\ReplyToEnquiry;
use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\ReplyTemplate;
use App\Notifications\ReviewInvitation;
use Illuminate\Http\Request;

class EnquiryInboxController extends Controller
{
    public function index(Request $request)
    {
        $host = $request->user()->host;

        // Reports about a listing and messages held by the scam screen are for the admin: the host never sees them.
        $enquiries = Enquiry::whereIn('island_id', $host->islands()->select('id'))->visibleToHost()
            ->with(['island', 'replies'])->latest()->paginate(20);

        return view('host.enquiries', ['enquiries' => $enquiries, 'templates' => $host->replyTemplates]);
    }

    public function update(Request $request, Enquiry $enquiry)
    {
        $this->authorize('update', $enquiry);
        $enquiry->update($request->validate(['status' => 'required|in:new,contacted,completed,closed']));

        if ($enquiry->status === 'completed' && $enquiry->user && ! $enquiry->review_invited_at) {
            $enquiry->user->notify(new ReviewInvitation($enquiry));
            $enquiry->update(['review_invited_at' => now()]);
        }

        return back()->with('status', 'Enquiry updated.');
    }

    public function reply(Request $request, Enquiry $enquiry, ReplyToEnquiry $replyTo)
    {
        $this->authorize('update', $enquiry);
        $data = $request->validate(['body' => 'required|string|min:2|max:3000', 'share_email' => 'nullable|boolean']);

        $replyTo($enquiry, $request->user(), $data['body'], $request->boolean('share_email'));

        return back()->with('status', 'Reply sent to '.$enquiry->name.'.');
    }

    public function storeTemplate(Request $request)
    {
        $data = $request->validate(['title' => 'required|string|max:60', 'body' => 'required|string|min:2|max:3000']);
        abort_if($request->user()->host->replyTemplates()->count() >= 20, 422, 'You can keep up to 20 templates.');
        $request->user()->host->replyTemplates()->create($data);

        return back()->with('status', 'Template saved.');
    }

    public function destroyTemplate(Request $request, ReplyTemplate $template)
    {
        abort_unless($template->host_id === $request->user()->host?->id, 404);
        $template->delete();

        return back()->with('status', 'Template deleted.');
    }
}
