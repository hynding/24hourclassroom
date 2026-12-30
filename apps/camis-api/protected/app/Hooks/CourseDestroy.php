<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\CourseDestroyEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\CourseController@destroy, at api/courses/{course}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class CourseDestroy extends LegacyRoute implements CourseDestroyEndpoint
{
}
