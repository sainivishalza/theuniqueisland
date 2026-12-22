<x-panel :title="__('Your favourites')">
    <div class="panel-page max-w-7xl"><h1 class="text-4xl font-bold">{{ __('Your favourites') }}</h1><div class="gold-rule mt-3"></div>
        @if (session('status'))<p class="mt-4 alert alert-success">{{ session('status') }}</p>@endif
        @if ($islands->isEmpty())<div class="mt-8 rounded-2xl bg-sand p-8 text-center"><p class="font-display text-2xl">{{ __('Nothing saved yet. Tap Save on any island.') }}</p><a class="btn-primary mt-4" href="{{ route('islands.index') }}">{{ __('Browse islands') }}</a></div>@endif
        <form method="POST" action="{{ route('favourites.alerts') }}" class="mt-4 flex flex-wrap items-center gap-3 text-sm" hx-boost="false">@csrf @method('PATCH')
            <span>{{ __('Email me when a saved island\'s price drops:') }} <strong>{{ auth()->user()->price_alerts ? __('On') : __('Off') }}</strong></span>
            <input type="hidden" name="price_alerts" value="{{ auth()->user()->price_alerts ? 0 : 1 }}"><button class="btn-ghost !py-1.5">{{ auth()->user()->price_alerts ? __('Turn off') : __('Turn on') }}</button></form>
        <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">@foreach ($islands as $i)
            <div class="flex flex-col"><x-island-card :island="$i" :level="2" />
                <form method="POST" action="{{ route('favourites.note', $i->slug) }}" class="-mt-4 space-y-2 rounded-b-2xl bg-sand p-4 pt-8" hx-boost="false">@csrf @method('PATCH')
                    <label class="eyebrow" for="note-{{ $i->id }}">{{ __('Your private note (only you see it)') }}</label>
                    <textarea id="note-{{ $i->id }}" name="note" rows="2" maxlength="500" placeholder="{{ __('Write a reminder: price you would pay, questions to ask') }}" class="field text-sm">{{ $notes[$i->id] ?? '' }}</textarea>
                    <button class="btn-ghost !py-1.5 text-xs">{{ __('Save note') }}</button></form></div>@endforeach</div></div>
</x-panel>
