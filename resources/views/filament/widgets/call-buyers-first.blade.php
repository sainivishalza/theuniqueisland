<x-filament-widgets::widget>
    <x-filament::section heading="Call these buyers first" description="Serious enquiries, call-backs and viewings from the last {{ \App\Support\HotBuyers::DAYS }} days, and deals with a ready buyer. Hottest at the top.">
        @if ($rows->isEmpty())
            <p class="text-sm">Nobody is waiting for a call right now.</p>
        @else
            <ul class="divide-y">
                @foreach ($rows as $row)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2"><p class="text-sm font-semibold">{{ $row['name'] }}</p><x-filament::badge size="sm">{{ $row['kind'] }}</x-filament::badge></div>
                            <p class="text-sm">{{ $row['what'] }} · {{ $row['at']->diffForHumans() }}</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @if ($row['phone'])<x-filament::button tag="a" size="sm" icon="heroicon-o-phone" href="tel:{{ preg_replace('/[^0-9+]/', '', $row['phone']) }}">Call {{ $row['phone'] }}</x-filament::button>@endif
                            <x-filament::button tag="a" size="sm" color="gray" :href="$row['link']">Open</x-filament::button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
