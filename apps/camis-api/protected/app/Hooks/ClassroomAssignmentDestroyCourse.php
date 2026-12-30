<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\ClassroomAssignmentDestroyCourseEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\ClassroomAssignmentController@destroyCourse, at api/classes/{classroom}/courses/{course}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class ClassroomAssignmentDestroyCourse extends LegacyRoute implements ClassroomAssignmentDestroyCourseEndpoint
{
}
