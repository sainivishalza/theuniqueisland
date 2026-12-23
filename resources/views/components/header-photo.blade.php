@props(['slug'])
{{-- A wide photo from one live listing above a plain text page; nothing shows if that listing is gone. --}}
@php($island = \App\Models\Island::live()->where('slug', $slug)->with('media')->first())
@if ($island?->getFirstMedia('photos'))
    <figure class="mb-8">
        <x-island-media :island="$island" conversion="hero" :priority="true" sizes="(min-width: 768px) 720px, 100vw" class="h-52 w-full rounded-2xl object-cover sm:h-72" />
        <figcaption class="mt-1 text-end text-xs text-navy/70"><a class="inline-flex min-h-11 items-center underline" href="{{ route('islands.show', $island->slug) }}">{{ __('Photo: :name', ['name' => $island->getTranslation('title', 'en')]) }}</a></figcaption>
    </figure>
@endif
