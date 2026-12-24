<?php

namespace App\Support\Channels;

use App\Models\ChannelMessage;
use App\Models\Conversation;
use App\Models\SocialPost;
use App\Settings\MetaSettings;
use App\Support\Agent\AgentLog;
use App\Support\ChannelNotConnected;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * The Facebook Page and Instagram business account, through Meta's official Graph API.
 *
 * The owner connects with "Connect with Facebook" (OAuth): no password is ever stored, only tokens, encrypted. Messages and comments
 * arrive by webhook into Admin, Inbox, Facebook or Instagram; replies and posts go out only when a person presses send or publish.
 */
class Meta
{
    /** What the site asks the owner to allow when connecting. */
    public const SCOPES = ['pages_show_list', 'pages_read_engagement', 'pages_manage_posts', 'pages_manage_engagement', 'pages_messaging', 'read_insights',
        'instagram_basic', 'instagram_manage_messages', 'instagram_manage_comments', 'instagram_content_publish', 'business_management',
        'pages_manage_metadata'];

    /** Messenger and Instagram allow a free reply only within 24 hours of the person's last message. */
    public const WINDOW_HOURS = 24;

    public function __construct(private MetaSettings $settings) {}

    public function settings(): MetaSettings
    {
        return $this->settings;
    }

    public function connectedFor(string $channel): bool
    {
        return $channel === 'instagram' ? $this->settings->instagramConnected() : $this->settings->pageConnected();
    }

    /** The address of Meta's sign-in dialog for "Connect with Facebook". */
    public function authorizeUrl(string $state, string $redirect): string
    {
        return 'https://www.facebook.com/'.$this->version().'/dialog/oauth?'.http_build_query([
            'client_id' => $this->settings->app_id, 'redirect_uri' => $redirect, 'state' => $state, 'response_type' => 'code', 'scope' => implode(',', self::SCOPES),
        ]);
    }

    /** Turns the code from Meta's dialog into a long-lived user token and saves it. */
    public function connect(string $code, string $redirect): void
    {
        $short = $this->get('oauth/access_token', ['client_id' => $this->settings->app_id, 'client_secret' => $this->settings->app_secret, 'redirect_uri' => $redirect, 'code' => $code], false);
        $this->saveUserToken($this->exchange((string) ($short['access_token'] ?? '')));
    }

    /**
     * The Pages this login manages, with their Instagram business account.
     *
     * @return array<string, array{name: string, token: string, ig_id: ?string, ig_username: ?string}>
     */
    public function pages(): array
    {
        if (blank($this->settings->user_token)) {
            return [];
        }
        $data = $this->get('me/accounts', ['fields' => 'id,name,access_token,instagram_business_account{id,username}', 'limit' => 50], true, (string) $this->settings->user_token);

        return collect((array) ($data['data'] ?? []))->mapWithKeys(fn ($p) => [(string) $p['id'] => [
            'name' => (string) ($p['name'] ?? ''), 'token' => (string) ($p['access_token'] ?? ''),
            'ig_id' => $p['instagram_business_account']['id'] ?? null, 'ig_username' => $p['instagram_business_account']['username'] ?? null,
        ]])->all();
    }

    /** Uses this Page (and its Instagram account) for the inbox, posts and insights. Null when its webhooks are on, else why not. */
    public function selectPage(string $pageId): ?string
    {
        $page = $this->pages()[$pageId] ?? throw new ChannelRefused('That Page is not one this Facebook login manages.');
        $s = $this->settings;
        $s->page_id = $pageId;
        $s->page_name = $page['name'];
        $s->page_token = $page['token'];
        $s->ig_user_id = $page['ig_id'];
        $s->ig_username = $page['ig_username'];
        $s->save();
        // Messages and comments of this Page reach the site's webhook.
        try {
            $response = Http::acceptJson()->asForm()->timeout(20)->post($this->url($pageId.'/subscribed_apps'), ['subscribed_fields' => 'messages,feed', 'access_token' => $page['token']]);
        } catch (\Throwable) {
            return 'Meta did not answer.';
        }

        return $response->successful() ? null : Str::limit((string) ($response->json('error.message') ?? 'HTTP '.$response->status()), 200);
    }

    /**
     * Brings the Page's existing Messenger and Instagram chats into the Inbox. Only reads from Meta: nothing is ever sent.
     * Safe to run again, as messages already filed are skipped. Meta gives the text of the latest 20 messages of a chat only.
     *
     * @return array{conversations: int, messages: int, problems: array<int, string>}
     */
    public function importHistory(int $maxPages = 10): array
    {
        $result = ['conversations' => 0, 'messages' => 0, 'problems' => []];
        foreach (['facebook' => 'messenger', 'instagram' => 'instagram'] as $channel => $platform) {
            if (! $this->connectedFor($channel)) {
                continue;
            }
            try {
                $page = $this->get($this->settings->page_id.'/conversations', ['platform' => $platform, 'limit' => 25,
                    'fields' => 'participants,messages.limit(20){id,message,from,created_time}']);
                for ($pages = 1; ; $pages++) {
                    foreach ((array) ($page['data'] ?? []) as $thread) {
                        $filed = $this->importThread($channel, (array) $thread);
                        $result['messages'] += $filed;
                        $result['conversations'] += $filed > 0 ? 1 : 0;
                    }
                    $next = (string) ($page['paging']['next'] ?? '');
                    if (! str_starts_with($next, 'https://graph.facebook.com/')) {
                        break;
                    }
                    if ($pages >= $maxPages) {
                        $result['problems'][] = Conversation::CHANNELS[$channel].': only the newest chats were read.';
                        break;
                    }
                    $response = Http::acceptJson()->timeout(20)->get($next);
                    if (! $response->successful()) {
                        throw new ChannelRefused('Meta stopped part way. Run the import again.');
                    }
                    $page = (array) $response->json();
                }
            } catch (ChannelRefused $e) {
                $result['problems'][] = Conversation::CHANNELS[$channel].': '.$e->getMessage();
            } catch (ConnectionException) {
                // The exception's own message holds the address with the token in it, so it is not repeated.
                $result['problems'][] = Conversation::CHANNELS[$channel].': Meta did not answer. Run the import again.';
            }
        }

        return $result;
    }

    /** @param array<string, mixed> $thread */
    /** How many messages without text one import may ask Meta about, one request each. */
    private int $lookups = 100;

    /** What a message without text holds: a shared reel or post, a photo, a video or a file, as links. */
    private function media(string $channel, string $id): string
    {
        $placeholder = '[attachment or removed message: open '.Conversation::CHANNELS[$channel].' to see it]';
        if ($this->lookups-- <= 0) {
            return $placeholder;
        }
        try {
            $m = $this->get($id, ['fields' => 'shares{link},attachments'.($channel === 'instagram' ? ',is_unsupported' : '')]);
        } catch (ChannelRefused|ConnectionException) {
            return $placeholder;
        }
        $lines = [];
        foreach ((array) ($m['shares']['data'] ?? []) as $share) {
            $lines[] = $this->linkLine((string) ($share['link'] ?? ''), 'Shared');
        }
        foreach ((array) ($m['attachments']['data'] ?? []) as $file) {
            $lines[] = $this->linkLine((string) ($file['image_data']['url'] ?? ''), 'Photo')
                ?? $this->linkLine((string) ($file['video_data']['url'] ?? ''), 'Video') ?? $this->linkLine((string) ($file['file_url'] ?? ''), 'File');
        }

        return implode("\n", array_filter($lines))
            ?: (($m['is_unsupported'] ?? false) ? '[Instagram does not let other apps show this message: open Instagram to see it]' : $placeholder);
    }

    /** "Reel: https://..." for a secure link, else nothing: only https addresses from outside are kept. */
    private function linkLine(string $url, string $label): ?string
    {
        if (! str_starts_with($url, 'https://')) {
            return null;
        }

        return (str_contains($url, 'instagram.com/reel/') ? 'Reel' : $label).': '.$url;
    }

    private function importThread(string $channel, array $thread): int
    {
        $ownIds = array_filter([$this->settings->page_id, $this->settings->ig_user_id]);
        $person = collect((array) ($thread['participants']['data'] ?? []))->first(fn ($p) => ! in_array((string) ($p['id'] ?? ''), $ownIds, true)
            // Instagram can list our own account under another id, so its username is checked as well.
            && ($channel !== 'instagram' || ($p['username'] ?? '') !== $this->settings->ig_username));
        if (blank($person['id'] ?? null)) {
            return 0;
        }
        $all = collect((array) ($thread['messages']['data'] ?? []))
            ->filter(fn ($m) => filled($m['id'] ?? null) && filled($m['created_time'] ?? null));
        // Ones filed earlier as "attachment" get their link now.
        foreach (ChannelMessage::whereIn('external_id', $all->pluck('id'))->where('body', 'like', '[attachment %')->get() as $old) {
            $old->update(['body' => Str::limit($this->media($channel, (string) $old->external_id), 4000, '')]);
        }
        $new = $all
            ->reject(fn ($m) => ChannelMessage::where('external_id', $m['id'])->exists());
        if ($new->isEmpty()) {
            return 0;
        }
        $conversation = Conversation::firstOrCreate(['channel' => $channel, 'contact_key' => 'dm:'.$person['id']]);
        $name = $person['name'] ?? $person['username'] ?? null;
        $conversation->contact_name = $conversation->contact_name ?: ($name ? Str::limit((string) $name, 160, '') : null);
        foreach ($new as $m) {
            $at = Carbon::parse($m['created_time'])->setTimezone((string) config('app.timezone'));
            $message = new ChannelMessage(['conversation_id' => $conversation->id, 'kind' => 'message', 'external_id' => $m['id'], 'sent_at' => $at,
                'direction' => in_array((string) ($m['from']['id'] ?? ''), $ownIds, true)
                    || ($channel === 'instagram' && filled($this->settings->ig_username) && ($m['from']['username'] ?? null) === $this->settings->ig_username) ? 'out' : 'in',
                'body' => Str::limit(filled($m['message'] ?? null) ? (string) $m['message'] : $this->media($channel, (string) $m['id']), 4000, '')]);
            // Dated when it was sent, so old chats are not taken for new ones (the AI agent looks at the last day).
            $message->created_at = $at;
            $message->save();
        }
        $last = $conversation->channelMessages()->reorder()->latest('sent_at')->latest('id')->first();
        $conversation->last_message_at = $last->sent_at;
        $conversation->last_preview = Str::limit(($last->direction === 'out' ? 'You: ' : '').trim(preg_replace('/\s+/', ' ', $last->body)), 200, '');
        $conversation->save();

        return $new->count();
    }

    /** Swaps the long-lived token for a fresh one (Meta keeps one for about 60 days) and the Page token with it. Null when fine, else why not. */
    public function refresh(): ?string
    {
        if (blank($this->settings->user_token)) {
            return 'Not connected.';
        }
        try {
            $this->saveUserToken($this->exchange((string) $this->settings->user_token));
            if (filled($this->settings->page_id)) {
                $this->selectPage((string) $this->settings->page_id);
            }
        } catch (\Throwable $e) {
            return Str::limit($e->getMessage(), 200);
        }

        return null;
    }

    public function disconnect(): void
    {
        $s = $this->settings;
        foreach (['user_token', 'user_token_expires_at', 'page_id', 'page_name', 'page_token', 'ig_user_id', 'ig_username'] as $key) {
            $s->{$key} = null;
        }
        $s->enabled = false;
        $s->save();
    }

    /** Replies on the conversation's own channel: a Messenger or Instagram message, or an answer under the latest comment. */
    public function reply(Conversation $conversation, string $body): ChannelMessage
    {
        if (! in_array($conversation->channel, ['facebook', 'instagram'], true)) {
            throw new ChannelRefused('Not a Facebook or Instagram conversation.');
        }
        if (! $this->connectedFor($conversation->channel)) {
            throw new ChannelNotConnected(Conversation::CHANNELS[$conversation->channel]);
        }
        $last = $conversation->channelMessages()->where('direction', 'in')->reorder()->latest('sent_at')->latest('id')->first() ?? throw new ChannelRefused('There is no message to answer yet.');
        if ($last->kind === 'comment') {
            $path = $conversation->channel === 'instagram' ? $last->external_id.'/replies' : $last->external_id.'/comments';
            $result = $this->post($path, ['message' => $body]);
        } else {
            if (Carbon::parse($last->sent_at)->lt(now()->subHours(self::WINDOW_HOURS))) {
                throw new ChannelRefused(Conversation::CHANNELS[$conversation->channel].' allows a free reply only within 24 hours of their last message.');
            }
            // Messenger and Instagram messages both go out through the Page (Meta's Messenger Platform), to the person's own id.
            $result = $this->post($this->settings->page_id.'/messages', ['recipient' => ['id' => Str::after($conversation->contact_key, 'dm:')], 'messaging_type' => 'RESPONSE', 'message' => ['text' => Str::limit($body, 1900, '')]]);
        }
        $message = ChannelMessage::create(['conversation_id' => $conversation->id, 'direction' => 'out', 'kind' => $last->kind, 'body' => $body,
            'external_id' => $result['message_id'] ?? $result['id'] ?? null, 'sent_at' => now()]);
        Conversation::record($conversation->channel, $conversation->contact_key, null, 'You: '.$body, now(), false);

        return $message;
    }

    /** Publishes one approved post now. */
    public function publish(SocialPost $post): void
    {
        if (! $this->connectedFor($post->channel)) {
            throw new ChannelNotConnected(SocialPost::CHANNELS[$post->channel]);
        }
        if ($post->channel === 'instagram') {
            if (blank($post->image_url)) {
                throw new ChannelRefused('Instagram needs a photo for every post.');
            }
            $container = $this->post($this->settings->ig_user_id.'/media', ['image_url' => $post->image_url, 'caption' => Str::limit($post->caption, 2200, '')]);
            $result = $this->post($this->settings->ig_user_id.'/media_publish', ['creation_id' => $container['id'] ?? '']);
        } else {
            $result = filled($post->image_url)
                ? $this->post($this->settings->page_id.'/photos', ['url' => $post->image_url, 'message' => $post->caption])
                : $this->post($this->settings->page_id.'/feed', ['message' => $post->caption]);
        }
        $post->update(['status' => 'published', 'published_at' => now(), 'external_id' => $result['post_id'] ?? $result['id'] ?? null, 'error' => null]);
        AgentLog::record('post_published', $post, ['channel' => $post->channel]);
    }

    /**
     * Reach and engagement of the last 7 days, as Meta reports them.
     *
     * @return array<string, int>
     */
    public function insights(): array
    {
        $out = [];
        if ($this->settings->pageConnected()) {
            $page = $this->get($this->settings->page_id.'/insights', ['metric' => 'page_impressions_unique,page_post_engagements', 'period' => 'week']);
            foreach ((array) ($page['data'] ?? []) as $metric) {
                $out['Facebook '.str_replace(['page_impressions_unique', 'page_post_engagements'], ['people reached', 'post engagements'], (string) $metric['name'])] = (int) (collect($metric['values'] ?? [])->last()['value'] ?? 0);
            }
        }
        if ($this->settings->instagramConnected()) {
            $ig = $this->get($this->settings->ig_user_id.'/insights', ['metric' => 'reach', 'period' => 'day', 'since' => now()->subDays(7)->timestamp, 'until' => now()->timestamp]);
            $out['Instagram people reached'] = (int) collect($ig['data'][0]['values'] ?? [])->sum('value');
        }

        return $out;
    }

    /** True when a webhook call really comes from Meta: its signature matches the app secret. */
    public function signatureValid(string $rawBody, ?string $signature): bool
    {
        $secret = (string) $this->settings->app_secret;

        return $secret !== '' && is_string($signature) && hash_equals('sha256='.hash_hmac('sha256', $rawBody, $secret), $signature);
    }

    /**
     * Files Messenger and Instagram messages and comments of a webhook call. Our own messages (echoes) are skipped.
     *
     * @param  array<string, mixed>  $payload
     */
    public function receive(array $payload): int
    {
        $channel = ($payload['object'] ?? '') === 'instagram' ? 'instagram' : (($payload['object'] ?? '') === 'page' ? 'facebook' : null);
        if (! $channel || ! $this->connectedFor($channel)) {
            return 0;
        }
        $ownIds = array_filter([$this->settings->page_id, $this->settings->ig_user_id]);
        $filed = 0;
        foreach ((array) ($payload['entry'] ?? []) as $entry) {
            foreach ((array) ($entry['messaging'] ?? []) as $event) {
                $from = (string) ($event['sender']['id'] ?? '');
                $id = (string) ($event['message']['mid'] ?? '');
                if ($from === '' || $id === '' || in_array($from, $ownIds, true) || ($event['message']['is_echo'] ?? false)) {
                    continue;
                }
                $text = (string) ($event['message']['text'] ?? '') ?: (collect((array) ($event['message']['attachments'] ?? []))
                    ->map(fn ($a) => $this->linkLine((string) ($a['payload']['url'] ?? ''), ['image' => 'Photo', 'video' => 'Video', 'audio' => 'Voice message', 'file' => 'File'][$a['type'] ?? ''] ?? 'Shared'))
                    ->filter()->implode("\n") ?: '[attachment received: open '.Conversation::CHANNELS[$channel].' to see it]');
                $filed += $this->file($channel, 'dm:'.$from, null, 'message', $text, $id, (int) (($event['timestamp'] ?? 0) / 1000));
            }
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                $value = (array) ($change['value'] ?? []);
                $isComment = ($channel === 'facebook' && ($change['field'] ?? '') === 'feed' && ($value['item'] ?? '') === 'comment' && ($value['verb'] ?? '') === 'add')
                    || ($channel === 'instagram' && ($change['field'] ?? '') === 'comments');
                $from = (string) ($value['from']['id'] ?? '');
                $id = (string) ($value['comment_id'] ?? $value['id'] ?? '');
                if (! $isComment || $from === '' || $id === '' || in_array($from, $ownIds, true)) {
                    continue;
                }
                $name = $value['from']['name'] ?? $value['from']['username'] ?? null;
                $filed += $this->file($channel, 'comments:'.$from, $name, 'comment', (string) ($value['message'] ?? $value['text'] ?? ''), $id, (int) ($value['created_time'] ?? 0));
            }
        }

        return $filed;
    }

    private function file(string $channel, string $key, ?string $name, string $kind, string $text, string $externalId, int $timestamp): int
    {
        if (ChannelMessage::where('external_id', $externalId)->exists()) {
            return 0;
        }
        $at = $timestamp > 0 ? Carbon::createFromTimestamp($timestamp) : now();
        $conversation = Conversation::record($channel, $key, $name, ($kind === 'comment' ? 'Comment: ' : '').$text, $at, true);
        ChannelMessage::create(['conversation_id' => $conversation->id, 'direction' => 'in', 'kind' => $kind, 'body' => Str::limit($text, 4000, ''), 'external_id' => $externalId, 'sent_at' => $at]);

        return 1;
    }

    private function exchange(string $token): array
    {
        $data = $this->get('oauth/access_token', ['grant_type' => 'fb_exchange_token', 'client_id' => $this->settings->app_id, 'client_secret' => $this->settings->app_secret, 'fb_exchange_token' => $token], false);
        if (blank($data['access_token'] ?? null)) {
            throw new ChannelRefused('Meta gave no token back. Check the App ID and App secret.');
        }

        return $data;
    }

    private function saveUserToken(array $data): void
    {
        $s = $this->settings;
        $s->user_token = (string) $data['access_token'];
        $s->user_token_expires_at = isset($data['expires_in']) ? now()->addSeconds((int) $data['expires_in'])->toIso8601String() : null;
        $s->enabled = true;
        $s->save();
    }

    private function version(): string
    {
        return $this->settings->graph_version ?: 'v23.0';
    }

    private function url(string $path): string
    {
        return 'https://graph.facebook.com/'.$this->version().'/'.ltrim($path, '/');
    }

    /** @return array<string, mixed> */
    private function get(string $path, array $query, bool $withToken = true, ?string $token = null): array
    {
        $response = Http::acceptJson()->timeout(20)->get($this->url($path), $query + ($withToken ? ['access_token' => $token ?? $this->settings->page_token] : []));
        if (! $response->successful()) {
            throw new ChannelRefused('Meta answered: '.Str::limit((string) ($response->json('error.message') ?? 'HTTP '.$response->status()), 200));
        }

        return (array) $response->json();
    }

    /** @return array<string, mixed> */
    private function post(string $path, array $body): array
    {
        $response = Http::acceptJson()->timeout(30)->withToken((string) $this->settings->page_token)->post($this->url($path), $body);
        if (! $response->successful()) {
            throw new ChannelRefused('Meta did not take it: '.Str::limit((string) ($response->json('error.message') ?? 'HTTP '.$response->status()), 200));
        }

        return (array) $response->json();
    }
}
