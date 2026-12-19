<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\DocumentRequest;
use App\Models\Island;
use App\Support\Watermark;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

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

        $copy = app(Watermark::class)->stamp($file->getPath(), (string) $file->mime_type, 'Shared with '.$documentRequest->user->email.' on '.now()->format('j M Y').' - The Unique Island');
        if (! $copy) {
            return redirect()->route('documents.index')->with('status', __('This file cannot be marked with your name, so it is not sent. Ask the host to upload it as a JPG or PNG picture.'));
        }

        return response($copy['body'], 200, [
            'Content-Type' => $copy['type'], 'Cache-Control' => 'private, no-store',
            'Content-Disposition' => 'attachment; filename="'.Str::slug(pathinfo($file->file_name, PATHINFO_FILENAME)).'-copy.'.$copy['extension'].'"',
        ]);
    }
}
