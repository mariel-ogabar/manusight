<?php

namespace App\Services\Alerts;

use RuntimeException;

/** Thrown when someone tries to resolve an alert whose condition still exists. */
class AlertStillActive extends RuntimeException
{
}
