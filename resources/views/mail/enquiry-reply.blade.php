<x-mail::message>
# Reply about {{ $island }}

{{ $host }} answered your enquiry:

<x-mail::panel>
{{ $body }}
</x-mail::panel>

@if ($canAnswer)
You can answer this email to reply to the host directly.
@else
The host has not shared an email address. Visit the island page to send another enquiry.
@endif

Reminder: never pay a deposit or send money before you have verified the title with an independent lawyer. We do not take payments on this site.
</x-mail::message>
