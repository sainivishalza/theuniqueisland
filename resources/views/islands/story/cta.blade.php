<section data-scene="cta" data-chapter="{{ __('Make an enquiry') }}" class="bg-navy px-5 py-24 text-center text-white sm:px-10">
    <div class="mx-auto max-w-2xl" data-reveal>
        <h2 class="font-display text-4xl font-bold uppercase sm:text-6xl">{{ $caption ?: $title }}</h2>
        <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
            <a href="{{ route('islands.show', $island->slug) }}#enquire" class="btn-primary !min-h-11">{{ in_array($island->listing_type, ['rent']) ? __('Request to book') : __('Make an enquiry') }}</a>
            @if ($site->whatsapp)<a href="https://wa.me/{{ preg_replace('/\D/', '', $site->whatsapp) }}?text={{ urlencode('Hello, I am interested in '.$title) }}" class="btn-ghost !min-h-11 !border-white/60 !text-white" rel="noopener" target="_blank">{{ __('WhatsApp') }}</a>@endif
            <button x-data type="button" class="btn-ghost !min-h-11 !border-white/60 !text-white" @click="navigator.share ? navigator.share({ title: @js($title), url: location.href }) : navigator.clipboard.writeText(location.href)">{{ __('Share') }}</button>
        </div>
        @if ($island->host)<p class="mt-8 text-sm text-white/80">{{ __('Hosted by') }} <strong>{{ $island->host->display_name }}</strong>@if ($island->host->verified_at) · {{ __('Verified host') }}@endif</p>@endif
        <a href="{{ route('islands.show', $island->slug) }}" class="mt-6 inline-block text-sm underline decoration-gold">{{ __('Back to the listing') }}</a>
    </div>
</section>
