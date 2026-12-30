<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\CourseCandidatesEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\CourseCandidatesController, at api/courses/candidates: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class CourseCandidates extends LegacyRoute implements CourseCandidatesEndpoint
{
}
