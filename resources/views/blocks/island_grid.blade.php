@php
    $q = \App\Models\Island::live()->withRating()->with(['country', 'media']);
    if (! empty($d['featured_only'])) { $q->where('is_featured', true); }
    if (! empty($d['country'])) { $q->where('country_code', strtoupper($d['country'])); }
    $islands = $q->latest('published_at')->take(max(1, min((int) ($d['count'] ?? 6), 24)))->get();
@endphp
@if ($islands->isNotEmpty())
    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6"><h2 class="text-3xl font-bold">{{ $d['title'] ?? 'Islands' }}</h2><div class="gold-rule mt-3"></div>
        <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">@foreach ($islands as $island)<x-island-card :island="$island" />@endforeach</div></section>
@endif
