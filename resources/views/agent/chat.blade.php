{{-- The AI chat box. Shown only when switched on in the server settings and an AI provider is set up. Replies are inserted as text, never as HTML. --}}
<div
    data-island="{{ request()->route('slug') }}"
    data-handed_off="{{ __('Our team will take this from here. Please write your email address below and they will reply to you.') }}"
    data-thanks="{{ __('Thank you. Our team will write to you by email.') }}"
    data-limit="{{ __('This chat has reached its limit. Please use the enquiry form and our team will reply.') }}"
    data-busy="{{ __('Sorry, the assistant cannot answer right now. Please try again later or use the enquiry form.') }}"
    x-data="{ open: false, text: '', busy: false, items: [], token: localStorage.getItem('agent-chat'),
        async send() {
            const message = this.text.trim();
            if (! message || this.busy) return;
            this.items.push({ me: true, text: message }); this.text = ''; this.busy = true;
            let d = { state: 'busy' };
            try {
                const r = await fetch('{{ route('agent.chat') }}', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ message, token: this.token, island: this.$root.dataset.island || null }) });
                if (r.ok) d = await r.json();
            } catch (e) {}
            if (d.token) { this.token = d.token; localStorage.setItem('agent-chat', d.token); }
            this.items.push({ me: false, text: d.state === 'answer' ? d.reply : (this.$root.dataset[d.state] || this.$root.dataset.busy) });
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
        <div x-ref="log" class="mt-3 h-[min(20rem,40vh)] overflow-y-auto text-sm" aria-live="polite">
            <template x-for="(item, i) in items" :key="i"><p class="mt-2 whitespace-pre-line rounded-2xl p-3" :class="item.me ? 'ms-auto bg-sand' : 'bg-navy text-white'" x-text="item.text"></p></template>
        </div>
        <form class="mt-3 flex gap-2" hx-boost="false" @submit.prevent="send()">
            <label class="sr-only" for="agent-chat-text">{{ __('Type your question') }}</label>
            <input id="agent-chat-text" x-model="text" maxlength="1000" class="field min-w-0 flex-1" placeholder="{{ __('Type your question') }}">
            <button class="btn-primary !py-2" :disabled="busy">{{ __('Send') }}</button>
        </form>
    </section>
</div>
