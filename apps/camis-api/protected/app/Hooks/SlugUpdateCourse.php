<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\SlugUpdateCourseEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\SlugController@updateCourse, at api/courses/{course}/slug: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class SlugUpdateCourse extends LegacyRoute implements SlugUpdateCourseEndpoint
{
}
