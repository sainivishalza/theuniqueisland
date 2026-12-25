<x-filament-widgets::widget>
    <x-filament::section heading="Call these buyers first" description="Serious enquiries, call-backs and viewings from the last {{ \App\Support\HotBuyers::DAYS }} days, and deals with a ready buyer. Hottest at the top.">
        @if ($rows->isEmpty())
            <p class="text-sm text-gray-500">Nobody is waiting for a call right now.</p>
        @else
            <ul class="divide-y divide-gray-200 dark:divide-white/10">
                @foreach ($rows as $row)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold">{{ $row['name'] }} <span class="ms-2 rounded bg-gray-100 px-2 py-0.5 text-xs font-medium dark:bg-white/10">{{ $row['kind'] }}</span></p>
                            <p class="text-sm text-gray-600 dark:text-gray-400">{{ $row['what'] }} · {{ $row['at']->diffForHumans() }}</p>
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
