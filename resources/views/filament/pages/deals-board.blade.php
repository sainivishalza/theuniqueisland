<x-filament-panels::page>
    <p class="text-sm">Open deals by stage. Closed deals show for 30 days. Use the arrows to move a deal one stage; lost deals stay in the Deals list.</p>
    <div class="grid gap-4 overflow-x-auto md:grid-cols-5">
        @foreach ($columns as $stage => $deals)
            <section class="min-w-56 rounded-xl bg-gray-50 p-3 dark:bg-white/5">
                <h2 class="mb-2 text-sm font-semibold">{{ \App\Models\Deal::STAGES[$stage] }} <span class="font-normal">({{ $deals->count() }})</span></h2>
                <div class="space-y-2">
                    @foreach ($deals as $deal)
                        <article class="rounded-lg bg-white p-3 text-sm shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" wire:key="deal-{{ $deal->id }}">
                            <p class="font-semibold">{{ $deal->buyer_name }}</p>
                            @if ($deal->island)<p class="truncate">{{ $deal->island->getTranslation('title', 'en') }}</p>@endif
                            <p class="text-xs">{{ $deal->updated_at->diffForHumans() }}@if ($deal->sale_value) · {{ $deal->currency }} {{ number_format((float) $deal->sale_value) }}@endif</p>
                            <div class="mt-2 flex justify-between">
                                <x-filament::icon-button icon="heroicon-o-arrow-left" label="Move back" size="sm" color="gray" wire:click="move({{ $deal->id }}, 'back')" :disabled="$stage === 'lead'" />
                                <x-filament::icon-button icon="heroicon-o-arrow-right" label="Move forward" size="sm" wire:click="move({{ $deal->id }}, 'forward')" :disabled="$stage === 'closed'" />
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</x-filament-panels::page>
