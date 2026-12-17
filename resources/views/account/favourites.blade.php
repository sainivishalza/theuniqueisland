<x-app-layout title="Your favourites">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6"><h1 class="text-4xl font-bold">Your favourites</h1><div class="gold-rule mt-3"></div>
        @if ($islands->isEmpty())<p class="mt-8">Nothing saved yet. Tap Save on any island.</p>@endif
        <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">@foreach ($islands as $i)<x-island-card :island="$i" :level="2" />@endforeach</div></div>
</x-app-layout>
