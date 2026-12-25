<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>Islands for sale and rent</title>
<style>*{box-sizing:border-box}body{margin:0;padding:12px;font-family:Inter,system-ui,sans-serif;color:#0B1D2A;background:#fff}a{color:inherit;text-decoration:none}form{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px}select,button{min-height:44px;border:1px solid #d1d5db;border-radius:999px;padding:0 14px;font:inherit;background:#fff}button{background:#0B1D2A;color:#fff;border-color:#0B1D2A}.grid{display:grid;gap:14px;grid-template-columns:repeat(auto-fill,minmax(240px,1fr))}.card{display:block;border:1px solid #e5e7eb;border-radius:16px;overflow:hidden}img{display:block;width:100%;height:170px;object-fit:cover;background:#F4EBDD}.b{padding:12px}h2{font:700 18px/1.25 'Playfair Display',Georgia,serif;margin:0 0 4px}p{margin:2px 0;font-size:14px}.price{font-weight:700;color:#0e7a89;margin-top:6px}.pages{display:flex;gap:10px;justify-content:center;margin:16px 0;font-size:14px}.pages a{text-decoration:underline}.s{font-size:12px;color:#556;text-align:center;margin-top:10px}</style></head>
<body>
<form method="GET">
    <select name="country" aria-label="Country"><option value="">All countries</option>@foreach ($countries as $code => $name)<option value="{{ $code }}" @selected(($filters['country'] ?? '') === $code)>{{ $name }}</option>@endforeach</select>
    <select name="type" aria-label="Buy or rent"><option value="">Buy or rent</option><option value="sale" @selected(($filters['type'] ?? '') === 'sale')>For sale</option><option value="rent" @selected(($filters['type'] ?? '') === 'rent')>For rent</option></select>
    <button>Search</button>
</form>
<div class="grid">
@forelse ($islands as $island)
    @php($cover = $island->getFirstMedia('photos')?->getUrl('card'))
    <a class="card" href="{{ route('islands.show', $island->slug) }}?ref={{ $partner->ref() }}" target="_blank" rel="noopener">
        @if ($cover)<img src="{{ $cover }}" alt="{{ $island->getTranslation('title', 'en') }}" loading="lazy">@else<img alt="" src="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==">@endif
        <div class="b"><h2>{{ $island->getTranslation('title', 'en') }}</h2><p>{{ $island->country?->name }}@if ($island->area_ha) · {{ \App\Support\Area::format($island->area_ha) }}@endif</p>
            @if ($island->sale_price)<p class="price">{{ \App\Support\Currency::format((float) $island->sale_price, $island->sale_currency ?? 'USD') }}</p>@endif
            @if ($island->rent_price_night)<p class="price">{{ \App\Support\Currency::format((float) $island->rent_price_night, $island->rent_currency ?? 'USD') }} / night</p>@endif</div></a>
@empty
    <p>No islands match this search yet.</p>
@endforelse
</div>
@if ($islands->hasPages())<div class="pages">@if ($islands->previousPageUrl())<a href="{{ $islands->previousPageUrl() }}">Previous</a>@endif<span>Page {{ $islands->currentPage() }} of {{ $islands->lastPage() }}</span>@if ($islands->nextPageUrl())<a href="{{ $islands->nextPageUrl() }}">Next</a>@endif</div>@endif
<p class="s">Islands from {{ $siteName }}</p>
</body></html>
