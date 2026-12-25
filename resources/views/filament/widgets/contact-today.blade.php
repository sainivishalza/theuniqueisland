<x-filament-widgets::widget>
    <x-filament::section heading="Also get back to today" description="Deals with no change for a week, brokers and law firms who answered, and owners who asked for a valuation. Oldest first.">
        @if ($rows->isEmpty())
            <p class="text-sm">Nothing else is waiting.</p>
        @else
            <ul class="divide-y">
                @foreach ($rows->take(15) as $row)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div class="min-w-0"><p class="text-sm font-semibold">{{ $row['name'] }}</p><p class="text-sm">{{ $row['why'] }} · {{ $row['at']->diffForHumans() }}</p></div>
                        <x-filament::button tag="a" size="sm" color="gray" :href="$row['link']">Open</x-filament::button>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
