<div style="display:grid;gap:8px;font-size:14px">
    @forelse ($offers as $offer)
        <div style="border:1px solid rgba(128,128,128,.25);border-radius:10px;padding:10px"><strong>{{ $offer->by === 'buyer' ? 'Buyer offered' : 'Seller countered' }} {{ $offer->currency }} {{ number_format((float) $offer->amount) }}</strong>
            <span style="opacity:.7"> &middot; {{ $offer->created_at->format('j M Y') }}</span>@if ($offer->note)<div>{{ $offer->note }}</div>@endif</div>
    @empty
        <p style="opacity:.7">No offers recorded yet.</p>
    @endforelse
</div>
