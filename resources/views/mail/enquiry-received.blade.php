<x-mail::message>
# New {{ $enquiry->type }} enquiry

- **Island:** {{ $enquiry->island->getTranslation('title', 'en') }}
- **From:** {{ $enquiry->name }} ({{ $enquiry->email }}{{ $enquiry->phone ? ', '.$enquiry->phone : '' }})
@if ($enquiry->offer_amount)
- **Offer:** {{ $enquiry->offer_currency }} {{ number_format((float) $enquiry->offer_amount) }}
@endif
@if ($enquiry->check_in)
- **Dates:** {{ $enquiry->check_in->toFormattedDateString() }} to {{ $enquiry->check_out?->toFormattedDateString() }}, {{ $enquiry->guests }} guests
@endif

{{ $enquiry->message }}

<x-mail::button :url="route('islands.show', $enquiry->island->slug)">
View the island
</x-mail::button>

Island link: {{ route('islands.show', $enquiry->island->slug) }}

Reply to this email to answer {{ $enquiry->name }}.
</x-mail::message>
