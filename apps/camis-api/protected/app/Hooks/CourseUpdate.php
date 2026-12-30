<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\CourseUpdateEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\CourseController@update, at api/courses/{course}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class CourseUpdate extends LegacyRoute implements CourseUpdateEndpoint
{
}
