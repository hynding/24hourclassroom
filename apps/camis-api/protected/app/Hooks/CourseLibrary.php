<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\CourseLibraryEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\CourseLibraryController, at api/library/courses: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class CourseLibrary extends LegacyRoute implements CourseLibraryEndpoint
{
}
