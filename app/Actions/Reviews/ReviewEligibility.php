<?php

namespace App\Actions\Reviews;

enum ReviewEligibility: string
{
    case Allowed = 'allowed';
    case NotEligible = 'not_eligible';
    case AlreadyReviewed = 'already_reviewed';

    public function allowed(): bool
    {
        return $this === self::Allowed;
    }

    public function message(): string
    {
        return match ($this) {
            self::Allowed => '',
            self::NotEligible => 'You can review an island after your enquiry has been completed.',
            self::AlreadyReviewed => 'You already reviewed this island.',
        };
    }

    /** Throws ReviewNotAllowed unless allowed. How that becomes an HTTP status is decided once, in bootstrap/app.php. */
    public function orFail(): void
    {
        if (! $this->allowed()) {
            throw new ReviewNotAllowed($this);
        }
    }
}
