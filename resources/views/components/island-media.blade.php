@props(['island', 'conversion' => 'card', 'sizes' => '(min-width: 1024px) 400px, (min-width: 640px) 50vw, 100vw', 'priority' => false])
@php($media = $island->getFirstMedia('photos'))
@php($tiny = $media?->hasGeneratedConversion('tiny') ? $media->getUrl('tiny') : null)
@if ($media)
    <img src="{{ $media->getUrl($conversion) }}"
         srcset="{{ $media->getUrl('thumb') }} 400w, {{ $media->getUrl('card') }} 800w, {{ $media->getUrl('hero') }} {{ app(\App\Settings\SiteSettings::class)->photo_max_width }}w"
         sizes="{{ $sizes }}" alt="{{ $media->getCustomProperty('alt') ?: implode(', ', array_filter([$island->getTranslation('title', 'en'), $island->region, $island->relationLoaded('country') ? $island->country?->name : null])) }}"
         @if ($priority) fetchpriority="high" @else loading="lazy" @endif width="800" height="600" decoding="async" @if ($tiny) style="background: url('{{ $tiny }}') center / cover" @endif {{ $attributes->class(['bg-sand']) }}>
@else
    <div role="img" aria-label="{{ $island->getTranslation('title', 'en') }}" {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center gap-2 bg-sand text-navy/70']) }}><svg viewBox="0 0 24 24" class="h-10 w-10 fill-none stroke-current" stroke-width="1.5" aria-hidden="true"><path d="M3 18c3 0 3 2 6 2s3-2 6-2 3 2 6 2M5 15c1-3 4-5 7-5s6 2 7 5M12 10V6M12 6c-2-2-4-1-4-1M12 6c2-2 4-1 4-1"/></svg><span class="text-sm font-semibold">{{ __('No photo yet') }}</span></div>
@endif
