@props(['island', 'conversion' => 'card', 'sizes' => '(min-width: 1024px) 400px, (min-width: 640px) 50vw, 100vw', 'priority' => false])
@php($media = $island->getFirstMedia('photos'))
@if ($media)
    <img src="{{ $media->getUrl($conversion) }}"
         srcset="{{ $media->getUrl('thumb') }} 400w, {{ $media->getUrl('card') }} 800w, {{ $media->getUrl('hero') }} 1600w"
         sizes="{{ $sizes }}" alt="{{ $media->getCustomProperty('alt') ?: $island->getTranslation('title', 'en') }}"
         @if ($priority) fetchpriority="high" @else loading="lazy" @endif decoding="async" {{ $attributes }}>
@else
    <div role="img" aria-label="{{ $island->getTranslation('title', 'en') }}" {{ $attributes->merge(['class' => '']) }}
         style="background:linear-gradient(135deg,hsl({{ ($island->id * 47) % 360 }} 55% 28%),hsl({{ ($island->id * 47 + 40) % 360 }} 60% 45%))"></div>
@endif
