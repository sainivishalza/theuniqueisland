{{-- The island's real views as large picture cards. Only material that exists gets a card; each mode keeps its honest explanation. --}}
@php
    $labels = \App\Support\Tour::labels((bool) $island->is_demo);
    $poster = $photos->first()?->getUrl('card');
    $pano = $tour['panoramas'][0]['preview'] ?? null;
    $cards = array_values(array_filter([
        $tour['panoramas'] ? ['tour', $pano, __('Explore in 360'), count($tour['panoramas']) === 1 ? __('1 scene') : __(':count scenes', ['count' => count($tour['panoramas'])])] : null,
        $tour['video'] ? ['video', $poster ?? $pano, __('Watch the video'), __('Drone video')] : null,
        $tour['model'] ? ['model', $photos->get(1)?->getUrl('card') ?? $poster ?? $pano, __('View the 3D scan'), __($labels[$island->tour_mode === 'scan' ? 'scan' : 'illustrated'][0])] : null,
        $island->story_enabled ? ['story', $photos->get(2)?->getUrl('card') ?? $tour['panoramas'][1]['preview'] ?? $poster ?? $pano, __('Explore the story'), __('Island Story')] : null,
    ]));
@endphp
@if ($cards || $tour['modes'])
    <section class="mt-6" aria-label="{{ __('Real views of this island') }}">
        @if ($cards)<ul class="grid gap-3 {{ count($cards) > 1 ? 'grid-cols-2' : 'grid-cols-1 exp-solo' }} {{ [1 => '', 2 => '', 3 => 'lg:grid-cols-3', 4 => 'lg:grid-cols-4'][count($cards)] }}">
            @foreach ($cards as [$kind, $image, $title_, $sub])
                <li class="{{ count($cards) === 3 && $loop->first ? 'col-span-2 lg:col-span-1' : '' }}">
                    @php($inner = view('islands.partials.experience-face', compact('kind', 'image', 'title_', 'sub')))
                    @if ($kind === 'tour')<button type="button" data-tour-open class="exp-card">{{ $inner }}</button>
                    @elseif ($kind === 'model')<button type="button" data-model-open class="exp-card">{{ $inner }}</button>
                    @elseif ($kind === 'video')<a href="#video" hx-boost="false" class="exp-card">{{ $inner }}</a>
                    @else<a href="{{ route('islands.story', $island->slug) }}" hx-boost="false" class="exp-card">{{ $inner }}</a>@endif
                </li>
            @endforeach
        </ul>@endif
        @if ($tour['modes'])
            <div class="mt-3 flex flex-wrap items-center gap-2">
                @foreach ($tour['modes'] as $mode)<x-badge class="{{ $mode === 'illustrated' ? '!bg-navy/70 !text-white' : '!bg-teal-ink !text-white' }}">{{ __($labels[$mode][0]) }}</x-badge>@endforeach
                <details class="text-xs text-navy/80"><summary class="cursor-pointer py-2 underline decoration-gold">{{ __('What am I looking at?') }}</summary>
                    <ul class="mt-1 space-y-1">@foreach ($tour['modes'] as $mode)<li><strong>{{ __($labels[$mode][0]) }}:</strong> {{ __($labels[$mode][1]) }}</li>@endforeach</ul></details>
            </div>
        @endif
        @if ($tour['model'])<div id="model-stage" hidden data-src="{{ $tour['model']['url'] }}" data-poster="{{ $photos->first()?->getUrl('hero') }}" data-alt="{{ $title }}" data-ar="{{ __('See it in your space (AR)') }}" data-labels="{{ json_encode($tour['model']['labels']) }}" class="relative mt-3"></div>@endif
        <p id="tour-fallback" hidden class="mt-2 text-sm text-navy/80">{{ __('Your device cannot show 360 views. The photos above show the island.') }}</p>
        @include('islands.partials.tour-overlay')
    </section>
@endif
