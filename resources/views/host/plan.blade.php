<x-panel title="{{ __('Your plan') }}">
    <div class="panel-page max-w-5xl"><div class="panel-hero"><p class="text-xs uppercase tracking-[0.25em] text-gold">{{ __('Hosting') }}</p><h1>{{ __('Your plan') }}</h1></div>
        @if (session('status'))<p class="mt-4 alert alert-success">{{ session('status') }}</p>@endif
        @if ($errors->any())<ul class="mt-4 alert alert-error">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif
        <section class="card mt-6 p-5"><p class="text-sm text-navy/70">{{ __('Current plan') }}</p><p class="font-display text-3xl font-bold">{{ $current->name }}</p>
            <p class="mt-1 text-sm">{{ __('Islands:') }} <strong>{{ $used }}</strong> {{ __('of') }} <strong>{{ $limit ?? 'unlimited' }}</strong>@if ($host->plan_ends_at && ! $current->is_default) · {{ __('runs until :date', ['date' => $host->plan_ends_at->toFormattedDateString()]) }}@endif @if ($current->featured) · {{ __('your islands are featured') }} @endif</p></section>
        @if ($pending)<p class="mt-4 rounded-xl bg-gold/10 p-3 text-sm">{{ __('You asked for the') }} <strong>{{ $pending->plan->name }}</strong> {{ __('plan on :date. We will email you an invoice.', ['date' => $pending->created_at->toFormattedDateString()]) }}</p>@endif
        <h2 class="mt-10 text-2xl font-semibold">{{ __('Plans') }}</h2><p class="text-sm text-navy/70">{{ __('No payment is taken on this site. Ask for a plan, we send an invoice, and activate it when it is paid.') }}</p>
        <div class="mt-4 grid gap-4 md:grid-cols-3">@forelse ($plans as $p)
            <article class="card flex flex-col p-5"><h3 class="text-xl font-semibold">{{ $p->name }}</h3><p class="font-display text-2xl font-bold">{{ $p->currency }} {{ number_format((float) $p->price, 2) }}@if ($p->period_days)<span class="text-sm font-normal"> / {{ __(':count days', ['count' => $p->period_days]) }}</span>@endif</p>
                <ul class="mt-2 list-disc pl-5 text-sm"><li>{{ $p->max_islands === null ? 'Unlimited islands' : 'Up to '.$p->max_islands.' islands' }}</li>@if ($p->featured)<li>{{ __('Your islands are shown first and badged Featured') }}</li>@endif</ul>
                @if ($p->description)<p class="mt-2 text-sm text-navy/70">{{ $p->description }}</p>@endif
                @if ($current->id === $p->id)<p class="mt-auto pt-3 text-sm font-semibold">{{ __('Your current plan') }}</p>
                @else<form method="POST" action="{{ route('host.plan.request') }}" class="mt-auto space-y-2 pt-3" hx-boost="false">@csrf<input type="hidden" name="plan_id" value="{{ $p->id }}"><input name="note" aria-label="{{ __('Note for us (optional)') }}" maxlength="500" placeholder="{{ __('Note for us (optional)') }}" class="field text-sm"><button class="btn-primary w-full">{{ $pending?->plan_id === $p->id ? 'Update my request' : 'Request this plan' }}</button></form>@endif</article>
        @empty<p class="text-navy/70">{{ __('No paid plans are on offer right now.') }}</p>@endforelse</div></div>
</x-panel>
