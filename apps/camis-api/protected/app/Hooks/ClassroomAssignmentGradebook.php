<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\ClassroomAssignmentGradebookEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\ClassroomAssignmentController@gradebook, at api/classes/{classroom}/gradebook: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class ClassroomAssignmentGradebook extends LegacyRoute implements ClassroomAssignmentGradebookEndpoint
{
}
