<x-panel :title="__('Saved searches')">
    <div class="panel-page max-w-3xl"><h1 class="text-4xl font-bold">{{ __('Saved searches') }}</h1><div class="gold-rule mt-3"></div>
        @if ($searches->isEmpty())<p class="mt-8">{{ __('No saved searches yet. Use "Save this search" on a listing page.') }}</p>@endif
        <ul class="mt-8 space-y-3">@foreach ($searches as $s)
            <li class="card flex items-center justify-between gap-4 p-5"><div><p class="font-semibold">{{ $s->name }}</p><p class="text-xs text-navy/70">{{ $s->email_alerts ? ($s->alert_frequency === 'instant' ? __('Instant email for each new match') : __('Daily email digest')) : __('No alerts') }}</p></div>
                <div class="flex gap-2"><a class="btn-ghost !py-2" href="{{ route(($s->filters['listing'] ?? null) === 'rent' ? 'islands.rent' : (($s->filters['listing'] ?? null) === 'sale' ? 'islands.buy' : 'islands.index'), \Illuminate\Support\Arr::except($s->filters, 'listing')) }}">{{ __('Run') }}</a>
                    <form method="POST" action="{{ route('searches.frequency', $s->id) }}" hx-boost="false">@csrf @method('PATCH')<input type="hidden" name="alert_frequency" value="{{ $s->alert_frequency === 'instant' ? 'daily' : 'instant' }}"><button class="btn-ghost !py-2">{{ $s->alert_frequency === 'instant' ? __('Switch to daily') : __('Switch to instant') }}</button></form>
                    <form method="POST" action="{{ route('searches.destroy', $s->id) }}" hx-boost="false">@csrf @method('DELETE')<button class="btn-ghost !py-2">{{ __('Delete') }}</button></form></div></li>@endforeach</ul></div>
</x-panel>
