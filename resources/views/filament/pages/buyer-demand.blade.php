<x-filament-panels::page>
    <p class="text-sm">Last 90 days: enquiries on islands in each country, island-wanted posts and saved searches, next to the live islands we show there. "Buyers per island" high means buyers are waiting and more sellers are needed there.</p>
    <x-filament::section>
        @if ($rows->isEmpty())
            <p class="text-sm">No buyer activity yet.</p>
        @else
            <table class="w-full text-sm">
                <thead><tr class="text-start"><th class="py-2 text-start">Country</th><th class="py-2 text-start">Buyer interest</th><th class="py-2 text-end">Enquiries</th><th class="py-2 text-end">Wanted</th><th class="py-2 text-end">Searches</th><th class="py-2 text-end">Live islands</th><th class="py-2 text-end">Buyers per island</th></tr></thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr class="border-t border-gray-200 dark:border-white/10">
                            <td class="py-2">{{ $row['country'] }}</td>
                            <td class="w-1/4 py-2"><div class="h-2 rounded bg-primary-500" style="width: {{ max(2, round($row['demand'] / $max * 100)) }}%"></div></td>
                            <td class="py-2 text-end">{{ $row['enquiries'] }}</td><td class="py-2 text-end">{{ $row['wanted'] }}</td><td class="py-2 text-end">{{ $row['searches'] }}</td>
                            <td class="py-2 text-end">{{ $row['islands'] }}</td>
                            <td class="py-2 text-end font-semibold">{{ $row['per_island'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-filament::section>
</x-filament-panels::page>
