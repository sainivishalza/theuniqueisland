@if ($tour['panoramas'])
<script type="application/json" id="tour-data">@json(['panoramas' => $tour['panoramas']])</script>
<div id="tour-overlay" hidden class="fixed inset-0 z-[100] bg-navy text-white" role="dialog" aria-modal="true" aria-label="{{ __('360 photo tour') }}">
    <div id="tour-viewer" class="h-[100dvh] w-full"></div>
    <div class="pointer-events-none absolute inset-x-0 top-0 z-[101] bg-gradient-to-b from-navy/80 to-transparent px-4 pb-10 pt-4">
        <p class="text-xs uppercase tracking-[0.25em] text-gold">{{ __('360 photo tour') }}</p>
        <p id="tour-title" class="mr-14 font-display text-xl font-semibold" aria-live="polite"></p>
    </div>
    <p id="tour-hint" class="pointer-events-none absolute left-1/2 top-1/2 z-[101] -translate-x-1/2 -translate-y-1/2 rounded-full bg-navy/70 px-5 py-2.5 text-center text-sm backdrop-blur transition-opacity duration-500">↔ {{ __('Drag to look around') }}</p>
    @if (count($tour['panoramas']) > 1)
        <div id="tour-scenes" class="absolute inset-x-0 bottom-12 z-[101] flex gap-2 overflow-x-auto px-3 py-2 sm:justify-center" role="group" aria-label="{{ __('Scenes') }}">
            @foreach ($tour['panoramas'] as $p)<button type="button" data-scene-id="{{ $p['id'] }}" class="tour-thumb"><img src="{{ $p['preview'] }}" alt="" loading="lazy"><span>{{ $p['label'] }}</span></button>@endforeach
        </div>
    @endif
    <button id="tour-close" type="button" class="absolute right-3 top-3 z-[102] flex h-11 w-11 items-center justify-center rounded-full bg-navy/80 text-2xl text-white ring-1 ring-white/30" aria-label="{{ __('Close') }}">×</button>
</div>
@endif
