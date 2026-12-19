<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\DocumentRequest;
use App\Models\Island;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Private document room: ask, host decides, read for a few days. Files stay on the private disk. */
class DocumentRoomController extends Controller
{
    public function index(Request $request)
    {
        $host = $request->user()->host;

        return view('account.documents', [
            'mine' => DocumentRequest::where('user_id', $request->user()->id)->with('island.media')->latest()->get(),
            'incoming' => $host ? DocumentRequest::whereIn('island_id', $host->islands()->select('id'))->with(['island', 'user'])->latest()->get() : collect(),
        ]);
    }

    public function store(Request $request, string $slug)
    {
        $island = Island::live()->where('slug', $slug)->firstOrFail();
        abort_if($island->host?->user_id === $request->user()->id, 403);

        $existing = DocumentRequest::firstOrCreate(['island_id' => $island->id, 'user_id' => $request->user()->id]);
        if ($existing->status === 'approved' && ! $existing->open()) {
            $existing->update(['status' => 'pending', 'expires_at' => null]);
        }

        return redirect()->route('documents.index')->with('status', 'Request sent. The host decides whether to share the documents.');
    }

    public function decide(Request $request, DocumentRequest $documentRequest)
    {
        Gate::authorize('update', $documentRequest);
        $approve = $request->validate(['decision' => 'required|in:approve,decline'])['decision'] === 'approve';
        $documentRequest->update(['status' => $approve ? 'approved' : 'declined', 'expires_at' => $approve ? now()->addDays(DocumentRequest::DAYS) : null]);

        return back()->with('status', $approve ? 'Access opened for '.DocumentRequest::DAYS.' days.' : 'Request declined.');
    }

    public function download(DocumentRequest $documentRequest, int $media)
    {
        Gate::authorize('read', $documentRequest);
        $file = $documentRequest->island->getMedia('documents')->firstWhere('id', $media);
        abort_unless($file, 404);

        return response()->download($file->getPath(), $file->file_name, ['Cache-Control' => 'private, no-store']);
    }
}
