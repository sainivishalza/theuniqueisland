@foreach ($islands as $island)
    <x-island-card :island="$island" :level="2" :priority="$islands->currentPage() === 1 && $loop->index < 3" />
@endforeach
@if ($islands->hasMorePages())
    <div id="results-more" class="col-span-full" hx-get="{{ $islands->appends(['partial' => 1])->nextPageUrl() }}" hx-trigger="revealed" hx-swap="outerHTML" hx-indicator="#skeletons">
        <div id="skeletons" class="htmx-indicator grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach (range(1, 3) as $i)<x-skeleton class="skeleton h-72" />@endforeach
        </div>
    </div>
@endif
