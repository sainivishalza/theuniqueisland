<x-app-layout :title="__('Page not found')">
    <div class="mx-auto max-w-xl px-4 py-24 text-center"><p class="font-display text-7xl text-gold-ink">404</p><h1 class="mt-4 text-3xl font-bold">{{ __('This island isn\'t on the map.') }}</h1>
        <x-button :href="route('islands.index')" class="mt-8">{{ __('Browse islands') }}</x-button></div>
</x-app-layout>
