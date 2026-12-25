{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
<channel>
<title>The Unique Island: new private islands</title>
<link>{{ route('home') }}</link>
<atom:link href="{{ route('feed.rss') }}" rel="self" type="application/rss+xml" />
<description>Private islands newly listed for sale and to rent.</description>
<language>en</language>
@foreach ($islands as $island)
<item>
<title>{{ $island->getTranslation('title', 'en') }}@if ($island->country), {{ $island->country->name }}@endif</title>
<link>{{ route('islands.show', $island->slug) }}</link>
<guid isPermaLink="true">{{ route('islands.show', $island->slug) }}</guid>
<pubDate>{{ ($island->published_at ?? $island->created_at)?->toRssString() }}</pubDate>
<description>{{ \Illuminate\Support\Str::limit(strip_tags((string) $island->getTranslation('description', 'en', false)), 300) }}@if ($island->sale_price) {{ \App\Support\Currency::format((float) $island->sale_price, $island->sale_currency) }}@endif</description>
@if ($image = $island->getFirstMediaUrl('photos', 'card'))<enclosure url="{{ $image }}" type="image/webp" length="0" />@endif
</item>
@endforeach
</channel>
</rss>
