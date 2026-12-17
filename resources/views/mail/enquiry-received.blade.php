<x-mail::message>
# New {{ $enquiry->type }} enquiry

**Island:** {{ $enquiry->island->getTranslation('title', 'en') }}
**From:** {{ $enquiry->name }} ({{ $enquiry->email }}{{ $enquiry->phone ? ', '.$enquiry->phone : '' }})
@if ($enquiry->check_in)
**Dates:** {{ $enquiry->check_in->toFormattedDateString() }} to {{ $enquiry->check_out?->toFormattedDateString() }}, {{ $enquiry->guests }} guests
@endif

{{ $enquiry->message }}
</x-mail::message>
