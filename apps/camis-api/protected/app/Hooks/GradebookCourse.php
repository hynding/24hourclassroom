<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\GradebookCourseEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\GradebookController@course, at api/courses/{course}/gradebook: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class GradebookCourse extends LegacyRoute implements GradebookCourseEndpoint
{
}
