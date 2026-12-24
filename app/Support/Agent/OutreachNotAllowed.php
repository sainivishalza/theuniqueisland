<?php

namespace App\Support\Agent;

use RuntimeException;

/** An outreach email that may not go now: the daily limit is reached, or the person said no. The message says which, for the admin. */
class OutreachNotAllowed extends RuntimeException {}
