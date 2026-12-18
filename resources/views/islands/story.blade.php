@php
    use App\Support\Currency;
    $title = $island->getTranslation('title', 'en');
    $words = preg_split('/\s+/', trim($title));
    $half = (int) ceil(count($words) / 2);
    $lineOne = implode(' ', array_slice($words, 0, $half));
    $lineTwo = implode(' ', array_slice($words, $half));
    $longestWord = max(array_map('mb_strlen', $words));
    // Font sizes in vw so the name always fits: one line on wide screens, the longest word on phones.
    $vw = round(max(4, min(14, 92 / (max(1, mb_strlen($title)) * 0.68))), 1);
    $vwp = round(max(6, min(22, 88 / (max(1, $longestWord) * 0.74))), 1);
    $site = app(\App\Settings\SiteSettings::class);
    $hero = $photos->first();
    $preload = collect([$hero?->getUrl('hero'), $photos->get(1)?->getUrl('hero')])->merge(collect($tour['panoramas'])->take(3)->pluck('preview'))->filter()->values()->all();
    $video = ($tour['video']['type'] ?? null) === 'file' ? $tour['video'] : null;
    $schema = array_filter([
        '@context' => 'https://schema.org', '@type' => 'WebPage', 'name' => $title.' · '.__('Island Story'), 'url' => route('islands.story', $island->slug),
        'about' => ['@type' => 'Place', 'name' => $title, 'geo' => $island->lat ? ['@type' => 'GeoCoordinates', 'latitude' => (float) $island->lat, 'longitude' => (float) $island->lng] : null],
        'primaryImageOfPage' => $hero ? ['@type' => 'ImageObject', 'url' => url($hero->getUrl('hero'))] : null,
        'video' => $tour['video'] ? ['@type' => 'VideoObject', 'name' => $title, 'description' => strip_tags((string) $island->getTranslation('tagline', 'en')) ?: $title, 'contentUrl' => $video ? $island->video_url : null, 'embedUrl' => $tour['video']['embed'], 'thumbnailUrl' => $hero ? url($hero->getUrl('hero')) : null, 'uploadDate' => ($island->published_at ?? $island->created_at)?->toIso8601String()] : null,
    ]);
@endphp
@push('head')
    @vite(['resources/js/story.js'])
    <noscript><style>#story-loader{display:none}</style></noscript>
@endpush
<x-app-layout :title="$title.' · '.__('Island Story')" :description="\Illuminate\Support\Str::limit(strip_tags((string) $island->getTranslation('tagline', 'en')) ?: strip_tags((string) $island->getTranslation('description', 'en')), 155)" :transparent="true" :schema="$schema" :image="$hero?->getUrl('hero')">
    <div id="story" data-story data-preload='@json($preload)'>
        <div id="story-loader" class="fixed inset-0 z-[200] flex flex-col items-center justify-center bg-navy text-white" role="status" aria-live="polite">
            <p class="font-display text-2xl text-gold">The Unique Island</p>
            <p class="mt-4 font-display text-6xl tabular-nums"><span id="story-count">0</span><span class="text-gold">%</span></p>
            <p class="mt-2 text-xs uppercase tracking-[0.3em] text-white/70">{{ __('Loading') }}</p>
        </div>
        <div id="story-progress" class="story-progress" aria-hidden="true"></div>
        <nav id="story-dots" class="story-dots" aria-label="{{ __('Chapters') }}"></nav>
        <div id="story-bar" class="story-bar">
            <span class="min-w-0 truncate"><span class="block truncate font-display font-semibold">{{ $title }}</span>@if ($island->sale_price)<span class="text-xs text-gold">{{ \App\Support\Currency::format((float) $island->sale_price, $island->sale_currency) }}</span>@endif</span>
            <a href="{{ route('islands.show', $island->slug) }}#enquire" class="btn-primary !min-h-11 shrink-0">{{ __('Make an enquiry') }}</a>
        </div>
        @foreach ($scenes as $scene)
            @include('islands.story.'.$scene['key'], ['caption' => $scene['caption']])
        @endforeach
    </div>
    @include('islands.partials.tour-overlay')
</x-app-layout>
