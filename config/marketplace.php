<?php

return [
    // How long a listing stays live after approval or renewal.
    'listing_days' => (int) env('LISTING_DAYS', 365),

    // Hosts get an email this many days before a listing expires.
    'expiry_warning_days' => (int) env('LISTING_EXPIRY_WARNING_DAYS', 14),
];
