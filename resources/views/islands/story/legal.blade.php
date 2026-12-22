@php $note = \App\Support\IslandVocab::OWNERSHIP_NOTES[$island->ownership_type] ?? null; $ticked = (array) $island->verification; @endphp
<section data-scene="legal" data-chapter="{{ __('Ownership and legal') }}" class="bg-navy px-5 py-20 text-white sm:px-10">
    <div class="mx-auto max-w-4xl">
        <p class="text-sm font-semibold uppercase tracking-[0.25em] text-gold" data-reveal>{{ $caption ?: __('Ownership and legal') }}</p>
        @if ($note)<h2 class="mt-3 font-display text-4xl font-bold" data-reveal><span class="badge !bg-gold">{{ __('Ownership') }}</span> {{ __($note[0]) }}{{ $island->lease_years ? ' ('.$island->lease_years.' '.__('years').')' : '' }}</h2><p class="mt-3 max-w-2xl text-white/85" data-reveal>{{ __($note[1]) }}</p>@endif
        <h3 class="mt-10 font-display text-xl font-semibold" data-reveal>{{ __('Documents we check') }}</h3>
        <ul class="mt-3 space-y-2 text-sm" data-reveal>@foreach (\App\Models\Island::VERIFICATION_CHECKS as $key => $label)<li class="flex items-start gap-2"><span aria-hidden="true" class="{{ in_array($key, $ticked, true) ? 'text-gold' : 'text-white/40' }}">{{ in_array($key, $ticked, true) ? '✓' : '○' }}</span><span class="{{ in_array($key, $ticked, true) ? '' : 'text-white/70' }}">{{ $label }}<span class="sr-only"> — {{ in_array($key, $ticked, true) ? __('done') : __('not yet done') }}</span></span></li>@endforeach</ul>
        <p class="mt-8 rounded-xl border border-gold/60 p-4 text-sm font-semibold" data-reveal>{{ __('Never pay a deposit before verifying title. This site does not take payments or deposits.') }} <a href="{{ route('how-we-verify') }}" class="underline decoration-gold">{{ __('What does Verified mean?') }}</a></p>
    </div>
</section>
