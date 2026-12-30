<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\CoursePracticeCheckEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\CoursePracticeController@check, at api/courses/{course}/tests/{test}/check: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class CoursePracticeCheck extends LegacyRoute implements CoursePracticeCheckEndpoint
{
}
