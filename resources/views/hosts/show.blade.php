<x-app-layout :title="$host->display_name" :schema="['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')], ['@type' => 'ListItem', 'position' => 2, 'name' => 'Hosts', 'item' => route('hosts.index')], ['@type' => 'ListItem', 'position' => 3, 'name' => $host->display_name]]]">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6">@if ($host->photoUrl())<img src="{{ $host->photoUrl() }}" alt="{{ $host->display_name }}" width="128" height="128" class="mb-4 h-32 w-32 rounded-full object-cover ring-4 ring-sand">@endif<h1 class="text-4xl font-bold">{{ $host->display_name }}</h1><div class="gold-rule mt-3"></div>
        @if ($host->confirmsListings())<x-badge class="mt-3">{{ __('Confirms listings regularly') }}</x-badge> @endif @if ($host->verified_at)<x-badge class="mt-3 !bg-teal-ink !text-white">Verified host</x-badge>@endif @if ($reply = $host->responseTimeLabel())<x-badge class="mt-3">{{ $reply }}</x-badge>@endif
        <p class="mt-4 max-w-2xl">{{ $host->bio }}</p>
        <x-verify-note class="mt-8 -mb-4" />
        <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">@foreach ($islands as $i)<x-island-card :island="$i" :level="2" />@endforeach</div></div>
</x-app-layout>
