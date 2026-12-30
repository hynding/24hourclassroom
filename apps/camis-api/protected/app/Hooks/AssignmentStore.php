<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\AssignmentStoreEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\AssignmentController@store, at api/tests/{test}/assignments: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class AssignmentStore extends LegacyRoute implements AssignmentStoreEndpoint
{
}
