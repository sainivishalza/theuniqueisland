<x-app-layout :title="'Private islands in '.$country->name" :description="'Private islands for sale and rent in '.$country->name.': '.$stats['count'].' listings with prices, sizes and ownership details.'" :schema="['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')], ['@type' => 'ListItem', 'position' => 2, 'name' => 'Countries', 'item' => route('countries.index')], ['@type' => 'ListItem', 'position' => 3, 'name' => $country->name]]]">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6">
        <nav aria-label="{{ __('Breadcrumb') }}" class="text-xs text-navy/70 -my-3 [&_a]:inline-block [&_a]:py-3.5"><a href="{{ route('home') }}">{{ __('Home') }}</a> / <a href="{{ route('countries.index') }}">{{ __('Countries') }}</a> / {{ $country->name }}</nav>
        <h1 class="mt-2 text-4xl font-bold">Private islands in {{ $country->name }}</h1><div class="gold-rule mt-3"></div>
        <dl class="mt-6 grid grid-cols-2 gap-4 text-sm md:grid-cols-4">
            <div class="rounded-2xl bg-sand p-4"><dt class="text-xs uppercase text-navy/70">{{ __('Live listings') }}</dt><dd class="font-display text-3xl font-bold">{{ $stats['count'] }}</dd><dd class="text-xs">{{ $stats['sale'] }} for sale · {{ $stats['rent'] }} to rent</dd></div>
            @if ($stats['min_price'])<div class="rounded-2xl bg-sand p-4"><dt class="text-xs uppercase text-navy/70">{{ __('Asking prices') }}</dt><dd class="font-display text-xl font-bold">{{ \App\Support\Currency::format((float) $stats['min_price'], 'USD') }} to {{ number_format(\App\Support\Currency::convert((float) $stats['max_price'], 'USD')) }}</dd></div>@endif
            @if ($stats['median_per_ha'])<div class="rounded-2xl bg-sand p-4"><dt class="text-xs uppercase text-navy/70">{{ __('Typical price per hectare') }}</dt><dd class="font-display text-xl font-bold">{{ \App\Support\Currency::format((float) $stats['median_per_ha'], 'USD') }}</dd><dd class="text-xs text-navy/70">{{ __('median asking price') }}</dd></div>@endif
            <div class="rounded-2xl bg-sand p-4"><dt class="text-xs uppercase text-navy/70">{{ __('Island types') }}</dt><dd>@foreach ($stats['types'] as $t => $n)<span class="mr-2">{{ $typeLabels[$t] ?? $t }} ({{ $n }})</span>@endforeach</dd></div>
        </dl>
        <p class="mt-4 text-xs text-navy/70">{{ __('Figures come from the live listings on this site and are asking prices, not sale prices. Ownership rules for foreigners differ by country: ask an independent local lawyer before you pay anything.') }}</p>
        @if ($rule)
            <section class="mt-8 max-w-3xl space-y-3 rounded-2xl bg-sand p-5 text-sm leading-relaxed [&_a]:underline">
                <h2 class="text-2xl font-semibold">{{ __('Can foreigners buy an island?') }}</h2>
                <div class="space-y-3">{!! \Illuminate\Support\Str::markdown($rule, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>
                <p><a href="{{ route('guides.show', 'can-foreigners-buy-an-island') }}">{{ __('Guides') }}: {{ __('Can foreigners buy an island?') }}</a></p>
            </section>
        @endif
        @if ($experts->isNotEmpty())
            <section class="mt-8"><h2 class="text-2xl font-semibold">{{ __('Sellers and brokers in :country', ['country' => $country->name]) }}</h2>
                <ul class="mt-3 flex flex-wrap gap-3 text-sm">@foreach ($experts as $expert)<li><a class="block rounded-xl border border-navy/10 px-4 py-2 hover:bg-sand" href="{{ route('hosts.show', $expert) }}"><strong>{{ $expert->display_name }}</strong> · {{ $expert->islands_count }} {{ __('islands') }}</a></li>@endforeach</ul></section>
        @endif
        <x-verify-note class="mt-8 -mb-4" />
        <div class="mt-8 grid gap-6 sm:grid-cols-2 xl:grid-cols-3">@foreach ($islands as $island)<x-island-card :island="$island" :level="2" />@endforeach</div>
        <p class="mt-8 flex flex-wrap gap-3 text-sm">@foreach (\App\Http\Controllers\Web\IslandController::BUDGETS as $budget)@if ($stats['min_price'] && $stats['min_price'] <= $budget)<a class="underline" href="{{ route('islands.country-under', [strtolower($country->code), $budget]) }}">Under {{ \App\Support\Currency::format((float) $budget, 'USD') }}</a>@endif @endforeach</p>
        <p class="mt-8"><a class="btn-ghost" href="{{ route('islands.index', ['country' => $country->code]) }}">Filter all islands in {{ $country->name }}</a></p>
    </div>
</x-app-layout>
