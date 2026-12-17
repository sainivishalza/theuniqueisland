<section class="relative flex min-h-[60vh] items-center overflow-hidden bg-navy text-white">
    @if (! empty($d['image']))<img src="{{ $d['image'] }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-40">@endif
    <div class="relative mx-auto w-full max-w-7xl px-4 py-20 sm:px-6"><h2 class="max-w-3xl text-5xl font-bold leading-tight" data-aos="fade-up">{{ $d['heading'] ?? '' }}</h2>
        @if (! empty($d['subheading']))<p class="mt-4 max-w-xl text-lg text-white/80">{{ $d['subheading'] }}</p>@endif
        @if (! empty($d['cta_label']) && ! empty($d['cta_url']))<x-button variant="gold" :href="$d['cta_url']" class="mt-8">{{ $d['cta_label'] }}</x-button>@endif</div>
</section>
