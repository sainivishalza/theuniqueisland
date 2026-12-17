<x-app-layout title="Availability">
    <div class="mx-auto max-w-3xl px-4 py-10"><h1 class="text-4xl font-bold">Availability</h1><div class="gold-rule mt-3"></div>
        <p class="mt-3 text-sm">{{ $island->getTranslation('title', 'en') }} · <a class="underline" href="{{ route('host.dashboard') }}">Back to dashboard</a></p>
        @if (session('status'))<p class="mt-4 alert alert-success">{{ session('status') }}</p>@endif
        @if ($errors->any())<ul class="mt-4 alert alert-error">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif
        @if ($island->status === 'live')<p class="mt-4 rounded-xl bg-sand p-3 text-xs">Show these dates in your own calendar (Google, Apple, Outlook): subscribe to <code class="break-all">{{ route('islands.calendar', $island->slug) }}</code>. It lists only the unavailable dates, no names.</p>@endif
        <form method="POST" action="{{ route('host.availability.store', $island) }}" class="mt-8 grid gap-3 sm:grid-cols-4" hx-boost="false">@csrf
            <input type="date" name="date_from" required class="field" aria-label="From"><input type="date" name="date_to" required class="field" aria-label="To">
            <select name="status" class="field"><option value="blocked">Blocked</option><option value="booked">Booked</option></select><button class="btn-primary">Block dates</button></form>
        <section class="mt-8" aria-label="Linked calendars"><h2 class="text-xl font-semibold">Link another calendar</h2>
            <p class="mt-1 text-sm text-navy/70">Paste the iCal link of your Airbnb, Booking.com or Google calendar. Its booked dates are imported every hour so you are not double-booked. Dates only: no guest details are read.</p>
            <ul class="mt-3 space-y-2">@foreach ($feeds as $f)<li class="card flex flex-wrap items-center justify-between gap-3 p-3 text-xs"><span class="break-all">{{ \Illuminate\Support\Str::limit($f->url, 70) }} · {{ $f->last_error ? 'Problem: '.$f->last_error : ($f->last_synced_at ? 'synced '.$f->last_synced_at->diffForHumans() : 'not synced yet') }}</span>
                <span class="flex gap-2"><form method="POST" action="{{ route('host.feeds.sync', [$island, $f]) }}">@csrf<button class="btn-ghost !py-1">Refresh</button></form><form method="POST" action="{{ route('host.feeds.destroy', [$island, $f]) }}">@csrf @method('DELETE')<button class="btn-ghost !py-1">Unlink</button></form></span></li>@endforeach</ul>
            <form method="POST" action="{{ route('host.feeds.store', $island) }}" class="mt-3 flex gap-2" hx-boost="false">@csrf<input name="url" type="url" required maxlength="500" placeholder="https://..." class="field" aria-label="iCal link"><button class="btn-ghost whitespace-nowrap">Link calendar</button></form></section>
        <ul class="mt-8 space-y-2">@forelse ($blocks as $b)
            <li class="card flex items-center justify-between p-4 text-sm"><span>{{ $b->date_from->toFormattedDateString() }} to {{ $b->date_to->toFormattedDateString() }} <x-badge>{{ $b->status }}</x-badge></span>
                @if ($b->feed_id)<span class="text-xs text-navy/70">Imported</span>@else<form method="POST" action="{{ route('host.availability.destroy', [$island, $b]) }}">@csrf @method('DELETE')<button class="btn-ghost !py-1.5">Release</button></form>@endif</li>
        @empty<li class="text-navy/70">No blocked dates.</li>@endforelse</ul></div>
</x-app-layout>
