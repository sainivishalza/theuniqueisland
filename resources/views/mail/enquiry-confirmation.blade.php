<x-mail::message>
# Thank you{{ ($nameless ?? false) ? '' : ', '.$enquiry->name }}

Your {{ $enquiry->type === 'rent' ? 'booking request' : 'enquiry' }} about **{{ $enquiry->island->getTranslation('title', 'en') }}** has been sent to the host, who will reply to this email address.

@if ($enquiry->check_in)
**Dates requested:** {{ $enquiry->check_in->toFormattedDateString() }} to {{ $enquiry->check_out?->toFormattedDateString() }}, {{ $enquiry->guests }} guests
@endif

Reminder: never pay a deposit before you have verified the title with an independent lawyer. We do not take payments on this site.

<x-mail::button :url="route('islands.show', $enquiry->island->slug)">View the island</x-mail::button>
</x-mail::message>
