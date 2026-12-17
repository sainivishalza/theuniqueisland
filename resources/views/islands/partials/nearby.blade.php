<div class="-mx-4 flex snap-x gap-6 overflow-x-auto px-4 pb-4">
    @foreach ($islands as $island)<div class="w-80 shrink-0 snap-start"><x-island-card :island="$island" /></div>@endforeach
</div>
