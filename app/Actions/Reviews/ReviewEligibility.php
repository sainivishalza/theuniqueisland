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

    public function httpStatus(): int
    {
        return match ($this) {
            self::Allowed => 200,
            self::NotEligible => 403,
            self::AlreadyReviewed => 409,
        };
    }

    public function message(): string
    {
        return match ($this) {
            self::Allowed => '',
            self::NotEligible => 'You can review an island after your enquiry has been completed.',
            self::AlreadyReviewed => 'You already reviewed this island.',
        };
    }

    /** For HTTP callers: stop the request with the right status. */
    public function orAbort(): void
    {
        abort_unless($this->allowed(), $this->httpStatus(), $this->message());
    }

    /** For non-HTTP callers. */
    public function orFail(): void
    {
        if (! $this->allowed()) {
            throw new ReviewNotAllowed($this);
        }
    }
}
