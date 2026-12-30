<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\CourseIndexEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\CourseController@index, at api/courses: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class CourseIndex extends LegacyRoute implements CourseIndexEndpoint
{
}
