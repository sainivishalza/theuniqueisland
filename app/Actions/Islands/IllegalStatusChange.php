<?php

namespace App\Actions\Islands;

use DomainException;

/** A status change that is not allowed from the listing's current status. */
class IllegalStatusChange extends DomainException {}
