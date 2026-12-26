<x-mail::message>
# The islands you picked

@foreach ($islands as $island)
- [{{ $island->getTranslation('title', 'en') }}]({{ route('islands.show', $island->slug) }})
@endforeach

Never pay a deposit before you have verified the title with an independent lawyer. We do not take payments on this site.

You received this because this address was typed on our site. We have not added it to any list.
</x-mail::message>
