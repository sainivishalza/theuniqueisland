<?php

namespace App\Actions\Islands;

use RuntimeException;

/** The listing is missing something required before review. `problems` is a list of plain-language sentences. */
class IslandNotReady extends RuntimeException
{
    /** @param array<int, string> $problems */
    public function __construct(public readonly array $problems)
    {
        parent::__construct('The listing is not ready to submit.');
    }
}
