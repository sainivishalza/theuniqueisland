<?php

namespace App\Http\Controllers\Web;

use App\Actions\Deals\PostDealMessage;
use App\Actions\Deals\RequestPartnerMeeting;
use App\Actions\Deals\RequestViewing;
use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\CountryGuide;
use App\Models\Deal;
use App\Models\DealMessage;
use App\Models\Task;
use App\Models\User;
use App\Support\Agent\AgentContext;
use App\Support\DealRoom;
use App\Support\PartnerMatch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

        $deal->load(['island', 'provider', 'host']);
        $firms = $role === 'buyer' && ! $deal->provider_id ? PartnerMatch::forDeal($deal, true) : collect();
        $guide = CountryGuide::approvedFor($deal->island?->country_code);

        return view('deals.show', ['deal' => $deal, 'role' => $role, 'messages' => $this->visibleMessages($request, $deal), 'firms' => $firms, 'guide' => $guide,
            'countries' => $role === 'buyer' ? Country::orderBy('name')->pluck('name', 'code') : collect()]);
    }

    /** The buyer's own answers for a partner firm: every one optional. */
    public function intake(Request $request, Deal $deal): RedirectResponse
    {
        abort_unless($this->role($request, $deal) === 'buyer', 403);
        $data = $request->validate([
            'buyer_citizenship' => 'nullable|string|size:2|alpha',
            'buying_as' => 'nullable|in:'.implode(',', array_keys(Deal::BUYING_AS)),
            'buyer_timeline' => 'nullable|in:'.implode(',', array_keys(Deal::TIMELINES)),
        ]);
        $deal->update(['buyer_citizenship' => filled($data['buyer_citizenship'] ?? null) ? strtoupper($data['buyer_citizenship']) : null] + array_intersect_key($data, array_flip(['buying_as', 'buyer_timeline'])));

        return redirect()->route('deals.show', $deal)->with('status', __('Thank you. This helps the partner firm prepare.'));
    }

    /** The buyer asks to meet one of the firms the owner approved for this island's country. */
    public function meeting(Request $request, Deal $deal, RequestPartnerMeeting $meeting): RedirectResponse
    {
        $data = $request->validate(['provider_id' => 'required|integer']);
        try {
            $provider = $meeting($deal, $request->user(), (int) $data['provider_id']);
        } catch (RuntimeException $e) {
            return back()->withErrors(['provider_id' => $e->getMessage()]);
        }

        return redirect()->route('deals.show', $deal)->with('status', __('We asked :firm to join this chat. Our team has been told too.', ['firm' => $provider->name]));
    }

    /** The buyer offers dates for a visit or a video call; the owner confirms it. */
    public function viewing(Request $request, Deal $deal, RequestViewing $viewing): RedirectResponse
    {
        $data = $request->validate(['dates' => 'required|array|max:3', 'dates.*' => 'nullable|date|after:today', 'mode' => 'required|in:visit,video', 'note' => 'nullable|string|max:300']);
        try {
            $viewing($deal, $request->user(), $data['dates'], $data['mode'], $data['note'] ?? null);
        } catch (RuntimeException $e) {
            return back()->withErrors(['dates' => $e->getMessage()]);
        }

        return redirect()->route('deals.show', $deal)->with('status', __('Thank you. Our team will agree a date with the broker and confirm it here.'));
    }

    /** One page with what a partner firm needs: the listing, what the buyer shared, the checklist and the files in the chat. */
    public function pack(Request $request, Deal $deal): View
    {
        abort_unless(in_array($this->role($request, $deal), ['partner', 'admin'], true), 403);
        $deal->load(['island.host', 'provider']);

        return view('deals.pack', ['deal' => $deal, 'facts' => $deal->island ? app(AgentContext::class)->facts($deal->island) : '',
            'files' => DealMessage::where('deal_id', $deal->id)->whereNotNull('attachment_path')->latest('id')->get(), 'guide' => CountryGuide::approvedFor($deal->island?->country_code)]);
    }

    /** A file shared in the chat, for the people in this deal only. */
    public function file(Request $request, Deal $deal, DealMessage $message): StreamedResponse
    {
        $this->role($request, $deal);
        abort_unless($message->deal_id === $deal->id && $message->attachment_path, 404);
        abort_if(DB::table('deal_blocks')->where(['deal_id' => $deal->id, 'user_id' => $request->user()->id, 'blocked_user_id' => $message->user_id])->exists(), 404);

        return Storage::disk('local')->download($message->attachment_path, $message->attachment_name);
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
        $data = $request->validate(['body' => 'required_without:file|nullable|string|max:3000', 'file' => 'nullable|file|max:'.PostDealMessage::FILE_KB.'|mimes:'.implode(',', PostDealMessage::FILE_TYPES)]);
        try {
            $post($deal, $request->user(), (string) ($data['body'] ?? ''), $request->file('file'));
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
