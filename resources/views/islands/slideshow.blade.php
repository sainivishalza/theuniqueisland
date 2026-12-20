<x-app-layout title="{{ $island->getTranslation('title', 'en') }}" description="{{ __('Slideshow made from the listing photos') }}">
    <div class="mx-auto max-w-4xl px-4 py-8" x-data="slideshow(@js($photos), @js($island->getTranslation('title', 'en')))">
        <h1 class="text-3xl font-bold">{{ $island->getTranslation('title', 'en') }}</h1>
        <p class="mt-1 text-sm text-navy/70">{{ __('Slideshow made from the listing photos') }}</p>
        <canvas x-ref="screen" width="800" height="450" class="mt-4 w-full rounded-2xl bg-navy" role="img" aria-label="{{ __('Slideshow made from the listing photos') }}"></canvas>
        <div class="mt-4 flex flex-wrap gap-3">
            <button type="button" class="btn-primary" @click="toggle" x-text="playing ? @js(__('Pause')) : @js(__('Play'))"></button>
            <button type="button" class="btn-ghost" x-show="canRecord" x-cloak @click="record" :disabled="recording" x-text="recording ? @js(__('Recording...')) : @js(__('Download video'))"></button>
            <a class="btn-ghost" href="{{ route('islands.show', $island->slug) }}">{{ __('Back to the island') }}</a>
        </div>
    </div>
</x-app-layout>
