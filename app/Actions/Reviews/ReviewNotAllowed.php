<?php

namespace App\Actions\Reviews;

use DomainException;

class ReviewNotAllowed extends DomainException
{
    public function __construct(public readonly ReviewEligibility $reason)
    {
        parent::__construct($reason->message(), $reason->httpStatus());
    }
}
