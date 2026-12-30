<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\ClassroomAssignmentDestroyEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\ClassroomAssignmentController@destroy, at api/classes/{classroom}/assignments/{classAssignment}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class ClassroomAssignmentDestroy extends LegacyRoute implements ClassroomAssignmentDestroyEndpoint
{
}
