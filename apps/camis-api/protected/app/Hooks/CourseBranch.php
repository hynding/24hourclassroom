<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\CourseBranchEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\CourseBranchController, at api/courses/{course}/branch: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class CourseBranch extends LegacyRoute implements CourseBranchEndpoint
{
}
