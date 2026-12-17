<x-app-layout title="Availability">
    <div class="mx-auto max-w-3xl px-4 py-10"><h1 class="text-4xl font-bold">Availability</h1><div class="gold-rule mt-3"></div>
        <p class="mt-3 text-sm">{{ $island->getTranslation('title', 'en') }} · <a class="underline" href="{{ route('host.dashboard') }}">Back to dashboard</a></p>
        @if (session('status'))<p class="mt-4 alert alert-success">{{ session('status') }}</p>@endif
        @if ($errors->any())<ul class="mt-4 alert alert-error">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif
        @if ($island->status === 'live')<p class="mt-4 rounded-xl bg-sand p-3 text-xs">Show these dates in your own calendar (Google, Apple, Outlook): subscribe to <code class="break-all">{{ route('islands.calendar', $island->slug) }}</code>. It lists only the unavailable dates, no names.</p>@endif
        <form method="POST" action="{{ route('host.availability.store', $island) }}" class="mt-8 grid gap-3 sm:grid-cols-4" hx-boost="false">@csrf
            <input type="date" name="date_from" required class="field" aria-label="From"><input type="date" name="date_to" required class="field" aria-label="To">
            <select name="status" class="field"><option value="blocked">Blocked</option><option value="booked">Booked</option></select><button class="btn-primary">Block dates</button></form>
        <ul class="mt-8 space-y-2">@forelse ($blocks as $b)
            <li class="card flex items-center justify-between p-4 text-sm"><span>{{ $b->date_from->toFormattedDateString() }} to {{ $b->date_to->toFormattedDateString() }} <x-badge>{{ $b->status }}</x-badge></span>
                <form method="POST" action="{{ route('host.availability.destroy', [$island, $b]) }}">@csrf @method('DELETE')<button class="btn-ghost !py-1.5">Release</button></form></li>
        @empty<li class="text-navy/70">No blocked dates.</li>@endforelse</ul></div>
</x-app-layout>
