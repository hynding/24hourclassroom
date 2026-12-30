<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\CourseStoreEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\CourseController@store, at api/courses: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class CourseStore extends LegacyRoute implements CourseStoreEndpoint
{
}
