<x-filament-panels::page>
    <div class="flex flex-wrap items-center gap-3">
        <p class="text-sm">{{ $checkedAt ? 'Last checked '.$checkedAt.' UTC.' : 'Not checked yet.' }} Photos that look the same on listings of two different hosts. Open both listings and ask the hosts who owns the photos.</p>
        <x-filament::button size="sm" wire:click="checkNow" wire:loading.attr="disabled">Check now</x-filament::button>
    </div>
    @forelse ($pairs as $pair)
        <x-filament::section>
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach (['a', 'b'] as $side)
                    @php($m = $pair[$side])
                    <div>
                        <img src="{{ $m->getUrl('thumb') }}" alt="" class="aspect-[4/3] w-full rounded-lg object-cover" loading="lazy">
                        @if ($m->model)<a class="mt-1 block text-sm font-semibold underline" href="{{ route('islands.show', $m->model->slug) }}" target="_blank">{{ $m->model->getTranslation('title', 'en') }}</a>@endif
                    </div>
                @endforeach
            </div>
            <p class="mt-2 text-xs">Difference: {{ $pair['distance'] }} of 64 (0 means identical).</p>
        </x-filament::section>
    @empty
        <p class="text-sm">No photo appears on listings of two different hosts.</p>
    @endforelse
</x-filament-panels::page>
