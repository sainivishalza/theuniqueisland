{{-- Optional voice note with the enquiry: record in the browser or choose an audio file. Sent with the form; only our team and the seller's contact can listen. --}}
<div x-data="{ rec: null, chunks: [], on: false, ready: false, secs: 0, timer: null,
        async start() { try { const s = await navigator.mediaDevices.getUserMedia({ audio: true }); this.chunks = []; this.rec = new MediaRecorder(s); this.rec.ondataavailable = e => this.chunks.push(e.data);
            this.rec.onstop = () => { s.getTracks().forEach(t => t.stop()); const f = new File(this.chunks, 'voice-note.webm', { type: this.rec.mimeType || 'audio/webm' }); const d = new DataTransfer(); d.items.add(f); this.$refs.file.files = d.files; this.ready = true; clearInterval(this.timer) };
            this.rec.start(); this.on = true; this.secs = 0; this.timer = setInterval(() => { this.secs++; if (this.secs >= 120) this.stop() }, 1000) } catch (e) { this.$refs.file.click() } },
        stop() { if (this.rec && this.on) { this.rec.stop(); this.on = false } } }" class="text-xs">
    <p class="font-medium">{{ __('Voice note (optional)') }}</p>
    <div class="mt-1 flex flex-wrap items-center gap-2">
        <button type="button" class="btn-ghost !py-1.5" x-show="!on" @click="start()">{{ __('Record') }}</button>
        <button type="button" class="btn-ghost !py-1.5" x-show="on" x-cloak @click="stop()">{{ __('Stop') }} (<span x-text="secs"></span>s)</button>
        <span x-show="ready" x-cloak>{{ __('Voice note added.') }}</span>
        <input x-ref="file" type="file" name="voice_note" accept="audio/*" class="max-w-48 text-xs" @change="ready = $event.target.files.length > 0">
    </div>
    <p class="mt-1 text-navy/70">{{ __('Up to 2 minutes or 5 MB.') }}</p>
</div>
