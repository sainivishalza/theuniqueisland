{{-- The AI chat box. Shown only when switched on in the server settings and an AI provider is set up. Replies are inserted as text, never as HTML. --}}
<div class="no-print fixed bottom-4 start-4 z-40"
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
    <button type="button" class="btn-primary !py-2" x-show="! open" @click="open = true">{{ __('Ask us about an island') }}</button>
    <section x-show="open" x-cloak class="w-80 rounded-2xl bg-white p-4 text-navy shadow-xl" role="dialog" aria-label="{{ __('Ask us about an island') }}">
        <div class="flex items-center justify-between">
            <p class="font-semibold">{{ __('Ask us about an island') }}</p>
            <button type="button" class="min-h-11 text-sm underline" @click="open = false">{{ __('Close') }}</button>
        </div>
        <p class="mt-2 text-xs">{{ __('An AI assistant answers from our listings. Our team handles offers, prices and visits.') }}</p>
        <div x-ref="log" class="mt-3 h-80 overflow-y-auto text-sm" aria-live="polite">
            <template x-for="(item, i) in items" :key="i"><p class="mt-2 whitespace-pre-line rounded-2xl p-3" :class="item.me ? 'ms-auto bg-sand' : 'bg-navy text-white'" x-text="item.text"></p></template>
        </div>
        <form class="mt-3 flex gap-2" @submit.prevent="send()">
            <label class="sr-only" for="agent-chat-text">{{ __('Type your question') }}</label>
            <input id="agent-chat-text" x-model="text" maxlength="1000" class="field flex-1" placeholder="{{ __('Type your question') }}">
            <button class="btn-primary !py-2" :disabled="busy">{{ __('Send') }}</button>
        </form>
    </section>
</div>
