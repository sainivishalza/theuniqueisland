{{-- Speak instead of typing: the browser's own speech recognition writes into this form's message box. Shown only where the browser has it. --}}
<div x-data="{ supported: !! (window.SpeechRecognition || window.webkitSpeechRecognition), listening: false, engine: null,
        toggle() {
            if (this.listening) { this.engine.stop(); return; }
            const box = this.$root.closest('form').querySelector('textarea[name=message]');
            this.engine = new (window.SpeechRecognition || window.webkitSpeechRecognition)();
            this.engine.lang = document.documentElement.lang || 'en';
            this.engine.continuous = true;
            this.engine.onresult = e => { for (let i = e.resultIndex; i < e.results.length; i++) { if (e.results[i].isFinal) box.value = (box.value + ' ' + e.results[i][0].transcript.trim()).trim().slice(0, 3000); } box.dispatchEvent(new Event('input', { bubbles: true })); };
            this.engine.onend = () => this.listening = false;
            this.engine.start(); this.listening = true;
        } }" x-show="supported" x-cloak>
    <button type="button" class="btn-ghost !py-1.5 text-xs" @click="toggle()" :aria-pressed="listening"><span x-show="! listening">{{ __('Speak instead of typing') }}</span><span x-show="listening">{{ __('Stop listening') }}</span></button>
</div>
