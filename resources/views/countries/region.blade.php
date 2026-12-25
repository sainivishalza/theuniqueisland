<x-app-layout :title="__('Private islands in :region, :country', ['region' => $region, 'country' => $country->name])" :description="__(':count private islands in :region, :country with prices, sizes and ownership details. Ask the owner or broker directly, free.', ['count' => $stats['count'], 'region' => $region, 'country' => $country->name])" :schema="$schema">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6">
        <nav aria-label="{{ __('Breadcrumb') }}" class="text-xs text-navy/70 -my-3 [&_a]:inline-block [&_a]:py-3.5"><a href="{{ route('home') }}">{{ __('Home') }}</a> / <a href="{{ route('countries.index') }}">{{ __('Countries') }}</a> / <a href="{{ route('countries.show', strtolower($country->code)) }}">{{ $country->name }}</a> / {{ $region }}</nav>
        <h1 class="mt-2 text-4xl font-bold">{{ __('Private islands in :region, :country', ['region' => $region, 'country' => $country->name]) }}</h1><div class="gold-rule mt-3"></div>
        <dl class="mt-6 grid grid-cols-2 gap-4 text-sm md:grid-cols-4">
            <div class="rounded-2xl bg-sand p-4"><dt class="text-xs uppercase text-navy/70">{{ __('Live listings') }}</dt><dd class="font-display text-3xl font-bold">{{ $stats['count'] }}</dd><dd class="text-xs">{{ __(':sale for sale, :rent to rent', ['sale' => $stats['sale'], 'rent' => $stats['rent']]) }}</dd></div>
            @if ($stats['min_price'])<div class="rounded-2xl bg-sand p-4"><dt class="text-xs uppercase text-navy/70">{{ __('Asking prices from') }}</dt><dd class="font-display text-xl font-bold">{{ \App\Support\Currency::format((float) $stats['min_price'], 'USD') }}</dd></div>@endif
        </dl>
        <p class="mt-4 text-xs text-navy/70">{{ __('Figures come from the live listings on this site and are asking prices, not sale prices. Ownership rules for foreigners differ by country: ask an independent local lawyer before you pay anything.') }}</p>
        <x-verify-note class="mt-8 -mb-4" />
        <div class="mt-8 grid gap-6 sm:grid-cols-2 xl:grid-cols-3">@foreach ($islands as $island)<x-island-card :island="$island" :level="2" />@endforeach</div>
        <div class="mt-8">{{ $islands->links() }}</div>
        @if ($others->isNotEmpty())
            <nav class="mt-8" aria-label="{{ __('Regions') }}"><h2 class="text-sm font-semibold uppercase tracking-wide text-navy/70">{{ __('Other regions in :country', ['country' => $country->name]) }}</h2>
                <ul class="mt-2 flex flex-wrap gap-2 text-sm">@foreach ($others as $r)<li><a class="inline-flex min-h-11 items-center rounded-xl border border-navy/10 px-4 hover:bg-sand" href="{{ route('countries.region', [strtolower($country->code), $r['slug']]) }}">{{ $r['name'] }} ({{ $r['count'] }})</a></li>@endforeach</ul></nav>
        @endif
        <p class="mt-8 flex flex-wrap gap-3"><a class="btn-ghost" href="{{ route('countries.show', strtolower($country->code)) }}">{{ __('All islands in :country', ['country' => $country->name]) }}</a><a class="btn-ghost" href="{{ route('wanted') }}">{{ __('Tell owners what you are looking for') }}</a></p>
    </div>
</x-app-layout>
