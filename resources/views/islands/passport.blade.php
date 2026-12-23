@php $title = $island->getTranslation('title', 'en'); @endphp
<x-app-layout :title="'Ownership passport: '.$title" :description="'What has and has not been checked for '.$title.'.'">
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <p class="no-print text-sm"><a class="inline-flex min-h-11 items-center underline" href="{{ route('islands.show', $island->slug) }}">{{ __('Back to') }} {{ $title }}</a></p>
        <h1 class="mt-3 text-3xl sm:text-4xl">{{ __('Ownership passport') }}</h1>
        <p class="mt-2 text-navy/70">{{ $title }} · {{ $island->region ? $island->region.', ' : '' }}{{ $island->country?->name }}</p>
        @if ($island->is_demo)<p class="mt-4 alert alert-error">{{ __('This is a demo listing. It is not a real island and nothing here has been checked.') }}</p>@endif

        <section class="mt-6 rounded-2xl border border-navy/15 p-5">
            <p class="text-sm text-navy/70">{{ __('Verification level') }}</p>
            <p class="font-display text-2xl font-semibold">{{ __($level) }}</p>
            <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                <div><dt class="text-navy/70">{{ __('Last verified') }}</dt><dd class="font-semibold">{{ $island->verified_at?->format('j M Y') ?? __('Not yet') }}</dd></div>
                <div><dt class="text-navy/70">{{ __('Site visited') }}</dt><dd class="font-semibold">{{ $island->site_visited_on?->format('j M Y') ?? __('Not yet') }}</dd></div>
                <div><dt class="text-navy/70">{{ __('Listed by') }}</dt><dd class="font-semibold">@if ($island->host)<a class="underline" href="{{ route('hosts.show', $island->host) }}">{{ $island->host->display_name }}</a>{{ $island->host->verified_at ? ' ('.__('verified host').')' : ' ('.__('host not verified').')' }}@else The Unique Island @endif</dd></div>
                <div><dt class="text-navy/70">{{ __('Documents expire') }}</dt><dd class="font-semibold">{{ $island->documents_expire_on?->format('j M Y') ?? __('Not recorded') }}</dd></div>
            </dl>
        </section>

        <section class="mt-6"><h2 class="text-xl">{{ __('How it is held') }}</h2>
            <p class="mt-2 font-semibold">{{ isset($title_note[0]) ? __($title_note[0]) : __('Ownership type not stated') }}{{ $island->lease_years ? ' ('.$island->lease_years.' years)' : '' }}</p>
            @if ($title_note)<p class="mt-1 text-sm">{{ __($title_note[1]) }}</p>@endif</section>

        <section class="mt-6"><h2 class="text-xl">{{ __('What we checked') }}</h2>
            <ul class="mt-2 divide-y divide-navy/10">@foreach (\App\Models\Island::VERIFICATION_CHECKS as $key => $label)<li class="flex items-center justify-between gap-4 py-3 text-sm"><span>{{ $label }}</span> <span class="badge shrink-0 {{ in_array($key, $checks, true) ? '!bg-success-surface !text-success' : '' }}">{{ in_array($key, $checks, true) ? __('Done') : __('Not done') }}</span></li>@endforeach</ul></section>

        <section class="mt-6 rounded-2xl bg-sand p-5 text-sm"><h2 class="text-lg">{{ __('What this does not mean') }}</h2>
            <p class="mt-2">{{ __('We do not search government land registries and we do not certify title. Have an independent local lawyer check the title before you pay anything. This site does not take payments or deposits.') }}</p></section>

        <div class="no-print mt-6 flex flex-wrap gap-3">
            <a href="{{ route('due-diligence', ['island' => $island->slug]) }}" class="btn-primary">{{ __('Open the buyer checklist') }}</a>
            <button type="button" class="btn-ghost" onclick="window.print()">{{ __('Print or save as PDF') }}</button>
        </div>
        <p class="mt-4 text-xs text-navy/60">Printed or viewed on {{ now()->format('j M Y') }}. The live page is the current record: {{ route('islands.passport', $island->slug) }}</p>
    </div>
</x-app-layout>
