@props(['island', 'conversion' => 'card'])
@php($url = $island->getFirstMediaUrl('photos', $conversion))
@if ($url)
    <img src="{{ $url }}" alt="{{ $island->getFirstMedia('photos')?->getCustomProperty('alt') ?: $island->getTranslation('title', 'en') }}" loading="lazy" {{ $attributes }}>
@else
    <div role="img" aria-label="{{ $island->getTranslation('title', 'en') }}" {{ $attributes->merge(['class' => '']) }}
         style="background:linear-gradient(135deg,hsl({{ ($island->id * 47) % 360 }} 55% 28%),hsl({{ ($island->id * 47 + 40) % 360 }} 60% 45%))"></div>
@endif
