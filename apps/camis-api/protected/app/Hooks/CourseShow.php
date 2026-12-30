<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\CourseShowEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\CourseController@show, at api/courses/{course}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class CourseShow extends LegacyRoute implements CourseShowEndpoint
{
}
