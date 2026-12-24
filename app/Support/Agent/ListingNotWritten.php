<?php

namespace App\Support\Agent;

use RuntimeException;

/** The listing writer saved nothing; the message says why, for the admin. */
class ListingNotWritten extends RuntimeException {}
