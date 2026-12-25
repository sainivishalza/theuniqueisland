<x-app-layout :title="__('Search by photo')" :description="__('Upload a photo of the kind of island you dream of and see listings whose photos look alike.')">
    <div class="mx-auto max-w-6xl px-4 py-10"><h1 class="text-4xl font-bold">{{ __('Search by photo') }}</h1><div class="gold-rule mt-3"></div>
        @if ($errors->any())<div class="alert-error mt-4" role="alert">{{ $errors->first() }}</div>@endif
        <p class="mt-4 max-w-3xl">{{ __('Upload a photo of the kind of island you like. We show islands whose photos look alike in shape, colour and light. The photo is not kept.') }}</p>
        <form method="POST" action="{{ route('islands.photo-search.run') }}" enctype="multipart/form-data" hx-boost="false" class="card mt-6 flex flex-wrap items-center gap-3 p-5">@csrf
            <input type="file" name="photo" accept="image/*" required class="text-sm">
            <button class="btn-primary">{{ __('Find similar islands') }}</button>
        </form>
        @if ($searched)
            <h2 class="mt-10 text-2xl font-semibold">{{ __('Islands with similar photos') }}</h2><div class="gold-rule my-3"></div>
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">@forelse ($islands as $island)<x-island-card :island="$island" :level="3" />@empty<p class="text-sm text-navy/70">{{ __('No listing photo looks close enough. Try another photo, or describe the island in words.') }} <a class="underline" href="{{ route('home') }}#ask">{{ __('Describe it') }}</a></p>@endforelse</div>
        @endif
    </div>
</x-app-layout>
