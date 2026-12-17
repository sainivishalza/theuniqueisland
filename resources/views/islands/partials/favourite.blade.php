<button hx-post="{{ route('favourites.toggle', $island->slug) }}" hx-swap="outerHTML" hx-boost="false"
        class="inline-flex min-h-11 items-center gap-2 rounded-full border border-navy/20 px-4 py-2 text-sm transition active:scale-90 hover:bg-sand"
        aria-pressed="{{ $favourited ? 'true' : 'false' }}">
    <svg class="h-5 w-5 {{ $favourited ? 'animate-heart-pop fill-red-600 text-red-600' : 'fill-none' }}" aria-hidden="true" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 21s-7-4.4-9.5-9A5.5 5.5 0 0 1 12 6a5.5 5.5 0 0 1 9.5 6c-2.5 4.6-9.5 9-9.5 9z"/></svg>
    {{ $favourited ? 'Saved' : 'Save' }}
</button>
