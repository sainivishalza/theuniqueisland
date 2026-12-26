<x-app-layout :title="__('Press')" :description="__('Facts about The Unique Island for journalists, and how to reach us.')">
    <div class="mx-auto max-w-3xl px-4 py-10"><h1 class="text-4xl font-bold">{{ __('Press') }}</h1><div class="gold-rule mt-3"></div>
        <p class="mt-6">{{ __('The Unique Island is a worldwide marketplace for private islands: islands for sale, islands to rent, and owners and brokers who list their own.') }}</p>
        <dl class="mt-6 grid grid-cols-2 gap-4 rounded-2xl bg-sand p-6">
            <div><dt class="text-xs uppercase tracking-wide text-navy/70">{{ __('Live listings') }}</dt><dd class="font-display text-3xl font-semibold tabular-nums">{{ number_format($islands) }}</dd></div>
            <div><dt class="text-xs uppercase tracking-wide text-navy/70">{{ __('Countries') }}</dt><dd class="font-display text-3xl font-semibold tabular-nums">{{ number_format($countries) }}</dd></div>
        </dl>
        <ul class="mt-6 list-disc space-y-2 ps-5 text-sm">
            <li>{{ __('Every listing shows the ownership type and a scam warning.') }}</li>
            <li>{{ __('The site never takes payments or deposits; buyers pay through their own lawyer.') }}</li>
            <li>{{ __('Owners and brokers list for free.') }}</li>
        </ul>
        @if ($newest->isNotEmpty())
            <h2 class="mt-8 text-2xl font-semibold">{{ __('Newest islands, for your story') }}</h2><div class="gold-rule my-3"></div>
            <ul class="divide-y divide-navy/10 text-sm" data-press-kit>@foreach ($newest as $i)<li class="py-2"><a class="inline-flex min-h-11 items-center underline" href="{{ route('islands.show', $i->slug) }}">{{ $i->getTranslation('title', 'en') }}</a> · {{ $i->country?->name }} · {{ \App\Support\Area::format($i->area_ha) }}</li>@endforeach</ul>
        @endif
        <p class="mt-6">{{ __('For interviews, figures or photos, write to us through the contact page.') }} <a class="underline" href="{{ route('page', 'contact') }}">{{ __('Contact us') }}</a></p>
    </div>
</x-app-layout>
