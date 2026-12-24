<x-panel :title="__('Partner firm')">
    <div class="panel-page max-w-4xl"><div class="panel-hero"><p class="text-xs uppercase tracking-[0.25em] text-gold">{{ __('Partner firm') }}</p><h1>{{ $provider->name }}</h1></div>
        <p class="mt-4 text-sm text-navy/70">{{ __('These are the deals our team asked you to help with. Talk with the buyer and our team in each deal\'s chat.') }}</p>
        @include('deals.partials.list', ['deals' => $deals])
    </div>
</x-panel>
