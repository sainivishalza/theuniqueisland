<x-wizard :island="$island" :step="$step" :steps="$steps" :files="true">
    @php($photos = $island->getMedia('photos'))
    <p class="text-sm">{{ __('Photos:') }} <strong>{{ $photos->count() }}</strong> {{ __('uploaded (minimum :count).', ['count' => \App\Http\Controllers\Host\IslandWizardController::MIN_PHOTOS]) }}</p>
    <div class="grid grid-cols-3 gap-2 sm:grid-cols-4">@foreach ($photos as $m)
        <figure class="relative"><img src="{{ $m->getUrl('thumb') ?: $m->getUrl() }}" alt="{{ $m->getCustomProperty('alt') }}" class="aspect-square w-full rounded-xl object-cover" loading="lazy">
            <button type="submit" form="del-{{ $m->id }}" class="absolute end-1 top-1 flex h-11 w-11 items-center justify-center rounded-full bg-white/90" aria-label="{{ __('Delete photo') }}">✕</button>
            @if ($loop->first)<span class="absolute left-1 top-1 rounded-full bg-gold px-2 text-xs font-semibold">{{ __('Cover') }}</span>@endif
            <div class="absolute inset-x-1 bottom-1 flex justify-between text-xs">
                <button type="submit" form="ord-{{ $m->id }}-up" class="h-11 w-11 rounded-full bg-white/90" aria-label="{{ __('Move photo earlier') }}" @disabled($loop->first)>←</button>
                @unless ($loop->first)<button type="submit" form="ord-{{ $m->id }}-cover" class="rounded-full bg-white/90 px-2">{{ __('Make cover') }}</button>@endunless
                <button type="submit" form="ord-{{ $m->id }}-down" class="h-11 w-11 rounded-full bg-white/90" aria-label="{{ __('Move photo later') }}" @disabled($loop->last)>→</button></div></figure>@endforeach</div>
    <label x-data="{ over: false }" @dragover.prevent="over = true" @dragleave="over = false" @drop.prevent="over = false; $refs.files.files = $event.dataTransfer.files"
           :class="over ? 'border-teal bg-teal/10' : 'border-navy/30'" class="block cursor-pointer rounded-2xl border-2 border-dashed p-8 text-center text-sm">
        {{ __('Drag photos here or click to choose (JPG, PNG, WebP, max 10 MB each)') }}
        <input x-ref="files" type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp" class="mt-3 block w-full"></label>
    <input name="alt" value="{{ old('alt') }}" placeholder="{{ __('Describe the photos (alt text, required when uploading)') }}" class="field">
    <input name="video_url" type="url" value="{{ old('video_url', $island->video_url) }}" placeholder="{{ __('Video URL (optional)') }}" class="field">
    <div><label class="text-sm font-semibold" for="documents_expire_on">{{ __('Lease or permit valid until (optional)') }}</label>
        <input id="documents_expire_on" name="documents_expire_on" type="date" value="{{ old('documents_expire_on', $island->documents_expire_on?->toDateString()) }}" class="field mt-1"><p class="mt-1 text-xs text-navy/70">{{ __('We remind you a month before so the documents are renewed in time.') }}</p></div>
    <div><p class="text-sm font-semibold">{{ __('Ownership documents') }}</p>
        <ul class="my-2 text-sm">@foreach ($island->getMedia('documents') as $d)<li class="flex items-center gap-2"><a class="underline" href="{{ route('host.islands.documents.download', [$island, $d]) }}">{{ $d->file_name }}</a> <button type="submit" form="del-{{ $d->id }}" class="underline">{{ __('remove') }}</button></li>@endforeach</ul>
        <input type="file" name="documents[]" aria-label="{{ __('Ownership documents') }}" multiple accept=".pdf,.jpg,.jpeg,.png" class="field"></div>
</x-wizard>
@foreach ($island->media as $m)
    @if ($m->collection_name === 'photos')@foreach (['up', 'down', 'cover'] as $mv)<form id="ord-{{ $m->id }}-{{ $mv }}" method="POST" action="{{ route('host.islands.media.order', [$island, $m, $mv]) }}" hidden>@csrf</form>@endforeach @endif
    <form id="del-{{ $m->id }}" method="POST" action="{{ route('host.islands.media.destroy', [$island, $m]) }}" hidden>@csrf @method('DELETE')</form>
@endforeach
