<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\AssignmentIndexEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\AssignmentController@index, at api/tests/{test}/assignments: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class AssignmentIndex extends LegacyRoute implements AssignmentIndexEndpoint
{
}
