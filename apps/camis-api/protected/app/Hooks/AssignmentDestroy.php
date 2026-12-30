<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\AssignmentDestroyEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\AssignmentController@destroy, at api/tests/{test}/assignments/{assignment}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class AssignmentDestroy extends LegacyRoute implements AssignmentDestroyEndpoint
{
}
