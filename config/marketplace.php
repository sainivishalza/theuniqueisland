<?php

return [

    /* Force every admin to set up authenticator-app two-factor before using the panel. Off by the owner's choice. */
    'admin_mfa_required' => (bool) env('ADMIN_MFA_REQUIRED', false),

    // How long a listing stays live after approval or renewal.
    'listing_days' => (int) env('LISTING_DAYS', 365),

    // Hosts get an email this many days before a listing expires.
    'expiry_warning_days' => (int) env('LISTING_EXPIRY_WARNING_DAYS', 14),

    // Shared hosting limits outgoing mail: a newsletter is released this many emails per minute.
    'newsletter_per_minute' => (int) env('NEWSLETTER_PER_MINUTE', 30),

    // How long personal data is kept (months). Enquiries hold names, emails and messages of people who never became customers.
    'retention' => [
        'enquiries_months' => (int) env('RETENTION_ENQUIRIES_MONTHS', 24),
        'unconfirmed_newsletter_days' => 7,
        'failed_jobs_days' => 30,
    ],
];
