<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\CoursePublishPublishEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\CoursePublishController@publish, at api/courses/{course}/publish: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class CoursePublishPublish extends LegacyRoute implements CoursePublishPublishEndpoint
{
}
