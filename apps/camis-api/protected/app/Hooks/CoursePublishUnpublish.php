<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\CoursePublishUnpublishEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\CoursePublishController@unpublish, at api/courses/{course}/unpublish: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class CoursePublishUnpublish extends LegacyRoute implements CoursePublishUnpublishEndpoint
{
}
