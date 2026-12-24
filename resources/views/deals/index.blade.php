<x-panel :title="__('Deal chats')">
    <div class="panel-page max-w-4xl"><div class="panel-hero"><p class="text-xs uppercase tracking-[0.25em] text-gold">{{ __('My account') }}</p><h1>{{ __('Deal chats') }}</h1></div>
        <p class="mt-4 text-sm text-navy/70">{{ __('Each deal has one private chat for the buyer, the broker or owner, the partner firm and our team. Nobody else can read it.') }}</p>
        @include('deals.partials.list', ['deals' => $deals])
    </div>
</x-panel>
