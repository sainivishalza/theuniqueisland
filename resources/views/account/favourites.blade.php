<x-app-layout title="Your favourites">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6"><h1 class="text-4xl font-bold">Your favourites</h1><div class="gold-rule mt-3"></div>
        @if (session('status'))<p class="mt-4 alert alert-success">{{ session('status') }}</p>@endif
        @if ($islands->isEmpty())<p class="mt-8">Nothing saved yet. Tap Save on any island.</p>@endif
        <form method="POST" action="{{ route('favourites.alerts') }}" class="mt-4 flex flex-wrap items-center gap-3 text-sm" hx-boost="false">@csrf @method('PATCH')
            <span>Email me when a saved island's price drops: <strong>{{ auth()->user()->price_alerts ? 'On' : 'Off' }}</strong></span>
            <input type="hidden" name="price_alerts" value="{{ auth()->user()->price_alerts ? 0 : 1 }}"><button class="btn-ghost !py-1.5">Turn {{ auth()->user()->price_alerts ? 'off' : 'on' }}</button></form>
        <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">@foreach ($islands as $i)
            <div><x-island-card :island="$i" :level="2" />
                <form method="POST" action="{{ route('favourites.note', $i->slug) }}" class="mt-2 space-y-1" hx-boost="false">@csrf @method('PATCH')
                    <label class="sr-only" for="note-{{ $i->id }}">Your private note about {{ $i->getTranslation('title', 'en') }}</label>
                    <textarea id="note-{{ $i->id }}" name="note" rows="2" maxlength="500" placeholder="Your private note (only you see it)" class="field text-sm">{{ $notes[$i->id] ?? '' }}</textarea>
                    <button class="btn-ghost !py-1.5 text-xs">Save note</button></form></div>@endforeach</div></div>
</x-app-layout>
