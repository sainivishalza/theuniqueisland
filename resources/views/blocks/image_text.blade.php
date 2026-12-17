<section class="mx-auto grid max-w-7xl items-center gap-10 px-4 py-14 sm:px-6 md:grid-cols-2">
    <img src="{{ $d['image'] ?? '' }}" alt="{{ $d['heading'] ?? '' }}" loading="lazy" class="rounded-2xl shadow-xl {{ ($d['side'] ?? 'left') === 'right' ? 'md:order-2' : '' }}">
    <div><h2 class="text-3xl font-bold">{{ $d['heading'] ?? '' }}</h2><div class="gold-rule my-3"></div>
        <div class="space-y-3">{!! \Illuminate\Support\Str::markdown($d['text'] ?? '', ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div></div>
</section>
