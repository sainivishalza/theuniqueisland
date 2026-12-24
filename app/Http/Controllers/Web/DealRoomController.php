<?php

namespace App\Http\Controllers\Web;

use App\Actions\Deals\PostDealMessage;
use App\Http\Controllers\Controller;
use App\Models\Deal;
use App\Models\DealMessage;
use App\Models\Task;
use App\Models\User;
use App\Support\DealRoom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

/** The private chat of each deal, shared by the buyer's, the host's or broker's and the partner firm's areas. */
class DealRoomController extends Controller
{
    public function index(Request $request): View
    {
        $deals = DealRoom::dealsFor($request->user())->with(['island', 'provider'])->withCount('messages')->latest('updated_at')->paginate(20);

        return view('deals.index', compact('deals'));
    }

    public function show(Request $request, Deal $deal): View
    {
        $role = $this->role($request, $deal);
        $this->markRead($request, $deal);

        return view('deals.show', ['deal' => $deal->load(['island', 'provider', 'host']), 'role' => $role, 'messages' => $this->visibleMessages($request, $deal)]);
    }

    /** The message list alone, fetched every few seconds while the chat is open. */
    public function messages(Request $request, Deal $deal): View
    {
        $this->role($request, $deal);
        $this->markRead($request, $deal);

        return view('deals.partials.messages', ['deal' => $deal->load(['island', 'provider', 'host']), 'messages' => $this->visibleMessages($request, $deal)]);
    }

    public function store(Request $request, Deal $deal, PostDealMessage $post): RedirectResponse
    {
        $data = $request->validate(['body' => 'required|string|min:1|max:3000']);
        try {
            $post($deal, $request->user(), $data['body']);
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['body' => $e->getMessage()]);
        }

        return redirect()->route('deals.show', $deal)->withFragment('latest');
    }

    /** Flags a message for our team to look at. */
    public function report(Request $request, Deal $deal, DealMessage $message): RedirectResponse
    {
        $this->role($request, $deal);
        abort_unless($message->deal_id === $deal->id, 404);
        if (! $message->reported_at) {
            $message->update(['reported_at' => now()]);
            Task::create(['title' => 'A message in deal #'.$deal->id.' was reported. Read it in Admin, Inbox, Deal chats.', 'due_on' => today()]);
        }

        return back()->with('status', __('Thank you. Our team will look at this message.'));
    }

    /** Hides another member's messages from this person in this deal, and stops emails about them. Our team still sees everything. */
    public function block(Request $request, Deal $deal, User $user): RedirectResponse
    {
        $this->role($request, $deal);
        abort_if($user->id === $request->user()->id || $user->hasAnyRole(['super_admin', 'admin']), 422);
        abort_unless(DealMessage::where('deal_id', $deal->id)->where('user_id', $user->id)->exists(), 404);
        DB::table('deal_blocks')->insertOrIgnore(['deal_id' => $deal->id, 'user_id' => $request->user()->id, 'blocked_user_id' => $user->id, 'created_at' => now(), 'updated_at' => now()]);
        Task::create(['title' => 'Someone blocked another member in deal #'.$deal->id.'. Check the chat in Admin, Inbox, Deal chats.', 'due_on' => today()]);

        return back()->with('status', __('You will no longer see this person\'s messages in this deal.'));
    }

    private function role(Request $request, Deal $deal): string
    {
        return DealRoom::roleFor($request->user(), $deal) ?? abort(403);
    }

    private function markRead(Request $request, Deal $deal): void
    {
        DB::table('deal_reads')->upsert([['deal_id' => $deal->id, 'user_id' => $request->user()->id, 'read_at' => now()]], ['deal_id', 'user_id'], ['read_at']);
    }

    /** @return Collection<int, DealMessage> */
    private function visibleMessages(Request $request, Deal $deal): Collection
    {
        $blocked = DB::table('deal_blocks')->where(['deal_id' => $deal->id, 'user_id' => $request->user()->id])->pluck('blocked_user_id');

        return DealMessage::where('deal_id', $deal->id)->whereNotIn('user_id', $blocked)->latest('id')->limit(200)->get()->reverse()->values();
    }
}
