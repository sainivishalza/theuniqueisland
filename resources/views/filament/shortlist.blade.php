<div style="display:grid;gap:8px;font-size:14px">
    @forelse ($islands as $island)
        <a href="{{ route('islands.show', $island->slug) }}" target="_blank" rel="noopener" style="display:block;border:1px solid rgba(128,128,128,.25);border-radius:10px;padding:10px"><strong>{{ $island->getTranslation('title', 'en') }}</strong>
            <span style="opacity:.7"> · {{ $island->country?->name }}@if ($island->sale_price) · {{ $island->sale_currency }} {{ number_format((float) $island->sale_price) }}@endif</span></a>
    @empty
        <p style="opacity:.7">This person has saved no islands.</p>
    @endforelse
</div>
