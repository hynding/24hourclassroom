<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\StudentAssignmentsEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\StudentAssignmentsController, at api/students/{user}/assignments: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class StudentAssignments extends LegacyRoute implements StudentAssignmentsEndpoint
{
}
