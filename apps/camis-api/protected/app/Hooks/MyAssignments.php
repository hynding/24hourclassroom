<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\MyAssignmentsEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\MyAssignmentsController, at api/assignments: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class MyAssignments extends LegacyRoute implements MyAssignmentsEndpoint
{
}
