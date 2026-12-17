<?php

namespace App\Actions\Plans;

use RuntimeException;

/** A host tried to add more islands than their plan allows. The HTTP status is chosen once, in bootstrap/app.php. */
class PlanLimitReached extends RuntimeException {}
