{{-- Asks a guest who is about to leave an island page whether they want island alerts. Shown at most once a month: on a computer when the mouse leaves the top of the window, on a phone when the visitor scrolls quickly back up, never after the visitor answered, and never before the cookie choice. --}}
@guest
<div x-data="{ open: false, armed: false,
        init() { if (localStorage.getItem('exitAsked') > Date.now() - 2592000000 || !localStorage.getItem('cookies')) return; setTimeout(() => this.armed = true, 15000);
            document.addEventListener('mouseout', (e) => { if (this.armed && !e.relatedTarget && e.clientY < 10) { this.open = true; this.armed = false; localStorage.setItem('exitAsked', Date.now()) } });
            if (matchMedia('(pointer: coarse)').matches) { let deepest = 0; addEventListener('scroll', () => { deepest = Math.max(deepest, scrollY); if (this.armed && deepest > innerHeight * 2 && deepest - scrollY > innerHeight * 0.8) { this.open = true; this.armed = false; localStorage.setItem('exitAsked', Date.now()) } }, { passive: true }) } } }"
     x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-navy/60 p-4" role="dialog" aria-modal="true" aria-labelledby="exit-title" @keydown.escape.window="open = false">
    <div class="card relative max-w-md bg-white p-6" @click.outside="open = false">
        <button type="button" class="absolute end-3 top-3 text-2xl leading-none" @click="open = false" aria-label="{{ __('Close') }}">&times;</button>
        <h2 id="exit-title" class="text-2xl font-semibold">{{ __('Get new islands by email') }}</h2>
        <p class="mt-2 text-sm">{{ __('We send new islands for sale and price drops, about once a week. Confirm by email; unsubscribe at any time.') }}</p>
        <form method="POST" action="{{ route('newsletter.subscribe') }}" hx-boost="false" class="mt-4 grid gap-3">@csrf <x-honeypot />
            <x-field name="email" :label="__('Your email')" type="email" required maxlength="190" autocomplete="email" />
            <div><x-turnstile /><button class="btn-primary">{{ __('Send me new islands') }}</button></div>
        </form>
    </div>
</div>
@endguest
