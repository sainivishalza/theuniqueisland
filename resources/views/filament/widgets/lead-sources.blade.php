<x-filament-widgets::widget>
    <x-filament::section heading="Where enquiries came from" description="Last 30 days, {{ $total }} enquiries. Add utm_source to links in ads and emails to see them here.">
        @if ($sources->isEmpty())
            <p class="text-sm">No enquiries yet.</p>
        @else
            <ul class="space-y-1 text-sm">@foreach ($sources as $source => $count)<li class="flex justify-between gap-3"><span class="truncate">{{ $source }}</span><span class="font-semibold">{{ $count }}</span></li>@endforeach</ul>
        @endif
        @if ($test)
            <h3 class="mt-4 text-sm font-semibold">Home headline test</h3>
            <ul class="mt-1 space-y-1 text-sm">@foreach ($test as $v => $row)<li><span class="font-semibold">{{ strtoupper($v) }}:</span> {{ $row['text'] }}: {{ $row['views'] }} visitors, {{ $row['enquiries'] }} enquiries @if ($row['views'])({{ round($row['enquiries'] / $row['views'] * 100, 2) }}%)@endif</li>@endforeach</ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
