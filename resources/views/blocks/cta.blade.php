<section class="bg-navy py-16 text-center text-white"><h2 class="text-3xl font-bold">{{ $d['heading'] ?? '' }}</h2>
    @if (! empty($d['text']))<p class="mx-auto mt-3 max-w-xl text-white/80">{{ $d['text'] }}</p>@endif
    @if (! empty($d['button_url']))<x-button variant="gold" :href="$d['button_url']" class="mt-6">{{ $d['button_label'] ?? 'Learn more' }}</x-button>@endif</section>
