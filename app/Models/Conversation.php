<?php

namespace App\Models;

use App\Support\Agent\BuyerDetails;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** One person on one channel, as listed in Admin, Inbox. Email messages live in mail_messages; the other channels' in channel_messages. */
class Conversation extends Model
{
    public const CHANNELS = ['email' => 'Email', 'whatsapp' => 'WhatsApp', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'deal' => 'Deal chats', 'site' => 'Site chat'];

    public const ICONS = ['email' => 'heroicon-o-envelope', 'whatsapp' => 'heroicon-o-chat-bubble-left-ellipsis', 'facebook' => 'heroicon-o-hand-thumb-up', 'instagram' => 'heroicon-o-camera', 'deal' => 'heroicon-o-users', 'site' => 'heroicon-o-chat-bubble-oval-left'];

    protected $fillable = ['channel', 'contact_key', 'contact_name', 'host_id', 'last_preview', 'last_message_at', 'unread', 'buyer_country', 'buyer_budget', 'buyer_wants'];

    protected function casts(): array
    {
        return ['last_message_at' => 'datetime', 'unread' => 'integer'];
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(Host::class);
    }

    public function channelMessages(): HasMany
    {
        return $this->hasMany(ChannelMessage::class)->oldest('sent_at')->oldest('id');
    }

    /** Files one message under its person and channel: newest first in the list, unread when it came in. */
    public static function record(string $channel, string $contactKey, ?string $name, string $preview, \DateTimeInterface $at, bool $incoming, ?int $hostId = null): self
    {
        $conversation = self::firstOrNew(['channel' => $channel, 'contact_key' => Str::limit(Str::lower(trim($contactKey)), 190, '')]);
        $conversation->fill([
            'contact_name' => $conversation->contact_name ?: ($name ? Str::limit($name, 160, '') : null),
            'host_id' => $conversation->host_id ?? $hostId,
            'last_preview' => Str::limit(trim(preg_replace('/\s+/', ' ', $preview)), 200, ''),
            'last_message_at' => $conversation->last_message_at && $conversation->last_message_at->greaterThan($at) ? $conversation->last_message_at : $at,
            'unread' => ($conversation->unread ?? 0) + ($incoming ? 1 : 0),
        ])->save();

        return $conversation;
    }

    /** Rebuilds one person's email conversation from Mail. Junk and the site's own notices stay out. */
    public static function syncEmail(?string $email): void
    {
        $email = Str::lower(trim((string) $email));
        if ($email === '' || in_array($email, MailMessage::siteAddresses(), true)) {
            return;
        }
        $mail = MailMessage::where('email', $email)->whereIn('direction', ['in', 'out'])->where('is_spam', false);
        $last = (clone $mail)->latest('sent_at')->latest('id')->first();
        if (! $last) {
            self::where('channel', 'email')->where('contact_key', $email)->delete();

            return;
        }
        self::updateOrCreate(['channel' => 'email', 'contact_key' => Str::limit($email, 190, '')], [
            'contact_name' => (clone $mail)->whereNotNull('name')->where('name', '!=', '')->latest('sent_at')->value('name'),
            'host_id' => (clone $mail)->whereNotNull('host_id')->latest('sent_at')->value('host_id'),
            'last_preview' => Str::limit((string) ($last->subject ?: $last->body), 200, ''),
            'last_message_at' => $last->sent_at,
            'unread' => (clone $mail)->where('direction', 'in')->whereNull('read_at')->count(),
        ]);
    }

    /**
     * The whole conversation, oldest first, as [direction, kind, subject, body, at], whichever table it lives in.
     *
     * @return array<int, array{direction: string, kind: string, subject: ?string, body: string, at: \DateTimeInterface}>
     */
    public function thread(int $limit = 50): array
    {
        if ($this->channel === 'email') {
            return MailMessage::where('email', $this->contact_key)->whereIn('direction', ['in', 'out'])->latest('sent_at')->limit($limit)->get()->reverse()
                ->map(fn (MailMessage $m) => ['direction' => $m->direction, 'kind' => 'message', 'subject' => $m->subject, 'body' => (string) $m->body, 'at' => $m->sent_at])->values()->all();
        }

        if ($this->channel === 'site') {
            $chat = AgentChat::find($this->chatId());

            return collect($chat?->messages ?? [])->take(-$limit)->map(fn (array $m) => ['direction' => $m['role'] === 'user' ? 'in' : 'out', 'kind' => 'message',
                'subject' => ['user' => 'Customer', 'assistant' => 'AI agent', 'team' => 'Our team'][$m['role']] ?? $m['role'], 'body' => (string) $m['text'], 'at' => isset($m['at']) ? Carbon::parse($m['at']) : null])->values()->all();
        }
        if ($this->channel === 'deal') {
            return DealMessage::where('deal_id', $this->dealId())->latest('id')->limit($limit)->get()->reverse()
                ->map(fn (DealMessage $m) => ['direction' => $m->role === 'admin' ? 'out' : 'in', 'kind' => 'message', 'subject' => DealMessage::ROLES[$m->role] ?? $m->role, 'body' => $m->body, 'at' => $m->created_at,
                    'file' => $m->attachment_path ? ['name' => $m->attachment_name, 'url' => route('deals.file', [$m->deal_id, $m->id])] : null])->values()->all();
        }

        // reorder(): the relation is oldest-first, which would hand back the oldest messages instead of the latest.
        return $this->channelMessages()->reorder()->latest('sent_at')->latest('id')->limit($limit)->get()->reverse()
            ->map(fn (ChannelMessage $m) => ['direction' => $m->direction, 'kind' => $m->kind, 'subject' => null, 'body' => $m->body, 'at' => $m->sent_at])->values()->all();
    }

    /** Saves what they said they want (country, budget, buy or rent) from their chat messages. */
    public function learnBuyer(): void
    {
        $texts = match ($this->channel) {
            'whatsapp', 'facebook', 'instagram' => $this->channelMessages()->where('direction', 'in')->reorder()->latest('sent_at')->latest('id')->limit(30)->pluck('body'),
            'site' => collect(AgentChat::find($this->chatId())?->messages ?? [])->where('role', 'user')->pluck('text')->reverse()->take(30),
            default => null,
        };
        if ($texts?->isNotEmpty()) {
            $this->update(array_filter(app(BuyerDetails::class)->read($texts)));
        }
    }

    /** "Philippines · to buy · budget $500k", or null when they have said none of it. */
    public function buyerSummary(): ?string
    {
        return implode(' · ', array_filter([
            $this->buyer_country ? (\Locale::getDisplayRegion('-'.$this->buyer_country, 'en') ?: $this->buyer_country) : null,
            $this->buyer_wants ? 'to '.$this->buyer_wants : null,
            $this->buyer_budget ? 'budget '.$this->buyer_budget : null,
        ])) ?: null;
    }

    /** Their address or number. Null when all we hold is the channel's own code (dm:123), which means nothing to a reader. */
    public function handle(): ?string
    {
        return preg_match('/^(dm|comments|chat|deal):/', (string) $this->contact_key) ? null : $this->contact_key;
    }

    /** What to call them on screen. */
    public function label(): string
    {
        return $this->contact_name ?: $this->handle() ?: 'Unknown person';
    }

    /** For a site chat, the customer's chat it belongs to. */
    public function chatId(): ?int
    {
        return $this->channel === 'site' ? (int) Str::after($this->contact_key, 'chat:') : null;
    }

    /** For a deal chat, the deal it belongs to. */
    public function dealId(): ?int
    {
        return $this->channel === 'deal' ? (int) Str::after($this->contact_key, 'deal:') : null;
    }

    /** Opening a conversation reads it, here and in Mail. */
    public function markRead(): void
    {
        $this->update(['unread' => 0]);
        if ($this->channel === 'email') {
            MailMessage::where('email', $this->contact_key)->where('direction', 'in')->whereNull('read_at')->update(['read_at' => now()]);
        }
    }
}
