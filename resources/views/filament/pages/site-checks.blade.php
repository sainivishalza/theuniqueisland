<x-filament-panels::page>
    @foreach (['Security' => $security, 'Mail delivery' => $mail] as $heading => $rows)
        <x-filament::section :heading="$heading">
            <ul class="divide-y">
                @foreach ($rows as $row)
                    <li class="flex items-start gap-3 py-2 text-sm">
                        <x-filament::badge :color="$row['ok'] ? 'success' : 'danger'">{{ $row['ok'] ? 'OK' : 'Fix' }}</x-filament::badge>
                        <div><p class="font-semibold">{{ $row['check'] }}</p><p class="break-all">{{ $row['note'] }}</p></div>
                    </li>
                @endforeach
            </ul>
        </x-filament::section>
    @endforeach
</x-filament-panels::page>
