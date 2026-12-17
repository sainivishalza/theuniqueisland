<x-app-layout title="Enquiries">
    <div class="mx-auto max-w-5xl px-4 py-10"><h1 class="text-4xl font-bold">Enquiries</h1><div class="gold-rule mt-3"></div>
        <div class="mt-6"><x-host-nav active="enquiries" /></div>
        @if (session('status'))<p class="mt-4 rounded-xl bg-teal/10 p-3 text-sm text-teal-ink">{{ session('status') }}</p>@endif
        <div class="mt-8 space-y-4">@forelse ($enquiries as $e)
            <article class="card p-5"><div class="flex flex-wrap items-start justify-between gap-3"><div>
                <p class="font-semibold">{{ $e->name }} <span class="font-normal text-navy/70">{{ $e->email }}{{ $e->phone ? ' · '.$e->phone : '' }}</span></p>
                <p class="text-xs text-navy/70">{{ ucfirst($e->type) }} · {{ $e->island->getTranslation('title', 'en') }} · {{ $e->created_at->diffForHumans() }}</p>
                @if ($e->check_in)<p class="text-xs">Dates: {{ $e->check_in->toFormattedDateString() }} to {{ $e->check_out?->toFormattedDateString() }}, {{ $e->guests }} guests</p>@endif</div>
                <form method="POST" action="{{ route('host.enquiries.update', $e) }}" class="flex gap-2">@csrf @method('PATCH')
                    <select name="status" class="rounded-xl border-navy/20 text-sm">@foreach (['new', 'contacted', 'completed', 'closed'] as $s)<option value="{{ $s }}" @selected($e->status === $s)>{{ ucfirst($s) }}</option>@endforeach</select>
                    <button class="btn-ghost !py-2">Update</button></form></div>
                <p class="mt-3 whitespace-pre-line text-sm">{{ $e->message }}</p></article>
        @empty<p class="text-navy/70">No enquiries yet.</p>@endforelse</div>
        <div class="mt-6">{{ $enquiries->links() }}</div></div>
</x-app-layout>
