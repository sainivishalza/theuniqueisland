{{-- The AI chat box. Shown only when switched on in the server settings and an AI provider is set up. Replies are inserted as text, never as HTML. --}}
<div
    data-island="{{ request()->route('slug') }}"
    data-handed_off="{{ __('Our team will take this from here. Please write your email address or WhatsApp number below and they will reply to you.') }}"
    data-thanks="{{ __('Thank you. Our team will write to you by email.') }}"
    data-limit="{{ __('This chat has reached its limit. Please use the enquiry form and our team will reply.') }}"
    data-busy="{{ __('Sorry, the assistant cannot answer right now. Please try again later or use the enquiry form.') }}"
    x-data="{ open: false, text: '', busy: false, items: [], token: localStorage.getItem('agent-chat'),
        // The conversation stays when the visitor moves to another page. Alpine runs init() by itself.
        init() {
            try { this.items = JSON.parse(localStorage.getItem('agent-chat-items') || '[]').slice(-30); } catch (e) {}
            this.$watch('items', value => { try { localStorage.setItem('agent-chat-items', JSON.stringify(value.slice(-30))); } catch (e) {} });
        },
        async send() {
            const message = this.text.trim();
            if (! message || this.busy) return;
            this.items = [...this.items, { me: true, text: message }]; this.text = ''; this.busy = true;
            this.$nextTick(() => { this.$refs.log.scrollTop = this.$refs.log.scrollHeight; });
            let d = { state: 'busy' };
            try {
                const ask = () => fetch('{{ route('agent.chat') }}', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ message, token: this.token, island: this.$root.dataset.island || null }) });
                let r = await ask();
                // A page left open past its session gets 419: take a fresh token from the same page and ask once more.
                if (r.status === 419) {
                    const html = await (await fetch(location.href, { cache: 'no-store' })).text();
                    document.querySelector('meta[name=csrf-token]').content = new DOMParser().parseFromString(html, 'text/html').querySelector('meta[name=csrf-token]').content;
                    r = await ask();
                }
                if (r.ok) d = await r.json();
            } catch (e) {}
            if (d.token) { this.token = d.token; localStorage.setItem('agent-chat', d.token); }
            this.items = [...this.items, { me: false, text: d.state === 'answer' ? d.reply : (this.$root.dataset[d.state] || this.$root.dataset.busy), cards: d.cards || [] }];
            this.busy = false;
            this.$nextTick(() => { this.$refs.log.scrollTop = this.$refs.log.scrollHeight; });
        } }">
    <button type="button" class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-navy text-white shadow-xl ring-1 ring-white/30" @click="open = ! open" :aria-expanded="open" aria-label="{{ __('Ask us about an island') }}" title="{{ __('Ask us about an island') }}"><svg class="h-6 w-6 fill-none" aria-hidden="true" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M4 5h16v11H9l-5 4z"/><path d="M8.5 10.5h.01M12 10.5h.01M15.5 10.5h.01"/></svg></button>
    <section x-show="open" x-cloak class="absolute bottom-full end-0 mb-3 w-80 max-w-[calc(100vw-2rem)] rounded-2xl bg-white p-4 text-navy shadow-2xl ring-1 ring-navy/10" role="dialog" aria-label="{{ __('Ask us about an island') }}">
        <div class="flex items-center justify-between">
            <p class="font-semibold">{{ __('Ask us about an island') }}</p>
            <button type="button" class="min-h-11 text-sm underline" @click="open = false">{{ __('Close') }}</button>
        </div>
        <p class="mt-2 text-xs">{{ __('An AI assistant answers from our listings. Our team handles offers, prices and visits.') }}</p>
        @php $chatPanels = app(\App\Settings\PanelSettings::class); @endphp
        @if ($chatPanels->chat_away)
            {{-- Worked out in the browser, because this page can be cached: the team's office hours in its own time zone. --}}
            <p class="mt-2 rounded-xl bg-sand p-2 text-xs" role="status" x-cloak
               x-data="{ away: (() => { try { const p = new Intl.DateTimeFormat('en-GB', { timeZone: @js($chatPanels->office_timezone), hour: '2-digit', minute: '2-digit', hour12: false, weekday: 'short' }).formatToParts(new Date()); const g = t => (p.find(x => x.type === t) || {}).value; const now = g('hour') + ':' + g('minute'); return ['Sat', 'Sun'].includes(g('weekday')) || now < @js($chatPanels->office_start) || now >= @js($chatPanels->office_end); } catch (e) { return false; } })() }" x-show="away">
                {{ $chatPanels->away_text ?: __('Our team is away right now. The assistant still answers, and a person replies when the office opens.') }}
            </p>
        @endif
        <div x-ref="log" class="mt-3 h-[min(20rem,40vh)] overflow-y-auto text-sm" aria-live="polite">
            {{-- Text only, never HTML. Paths to our own listing pages (every odd part of the split) become links. No spaces inside the p: they would show. --}}
            <template x-for="(item, i) in items" :key="i"><p class="mt-2 whitespace-pre-line break-words rounded-2xl p-3" :class="item.me ? 'ms-auto bg-sand' : 'bg-navy text-white'"><template x-for="(part, j) in item.text.split(/(\/(?:island|buy|rent|scam-alerts|directory|can-foreigners-buy-an-island)(?![a-z])(?:[\/?][\w=&\/?-]*)?)/)" :key="j"><span><template x-if="j % 2 === 1"><a class="underline" hx-boost="false" :href="part" x-text="part"></a></template><template x-if="j % 2 === 0"><span x-text="part"></span></template></span></template></p></template>
            <template x-for="(card, k) in items.flatMap((item, n) => (item.cards || []).map(c => ({ ...c, n }))).filter(c => c.n === items.length - 1)" :key="k">
                <a class="mt-2 flex items-center gap-3 rounded-2xl border border-navy/10 p-2" hx-boost="false" :href="card.url">
                    <template x-if="card.photo"><img :src="card.photo" :alt="card.title" class="h-14 w-20 rounded-xl object-cover" loading="lazy"></template>
                    <span><span class="block font-semibold" x-text="card.title"></span><span class="block text-xs" x-text="card.price || ''"></span></span>
                </a>
            </template>
            <div x-show="! items.length" class="mt-2 flex flex-wrap gap-2">
                @foreach (request()->route('slug') ? [__('What is the price?'), __('How do I get there?'), __('Can a foreigner buy it?')] : [__('Which islands do you have?'), __('How does buying work?'), __('Can a foreigner buy an island?')] as $question)
                    <button type="button" class="min-h-11 rounded-full border border-navy/20 px-3 text-start text-xs" @click="text = @js($question); send()">{{ $question }}</button>
                @endforeach
            </div>
            <p x-show="busy" class="mt-2 inline-block rounded-2xl bg-navy/10 p-3" role="status">{{ __('Writing a reply…') }}</p>
        </div>
        <form class="mt-3 flex gap-2" hx-boost="false" @submit.prevent="send()">
            <label class="sr-only" for="agent-chat-text">{{ __('Type your question') }}</label>
            <input id="agent-chat-text" x-model="text" maxlength="1000" class="field min-w-0 flex-1" placeholder="{{ __('Type your question') }}">
            <button class="btn-primary !py-2" :disabled="busy">{{ __('Send') }}</button>
        </form>
    </section>
</div>
