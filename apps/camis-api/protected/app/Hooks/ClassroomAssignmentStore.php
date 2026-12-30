<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\ClassroomAssignmentStoreEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\ClassroomAssignmentController@store, at api/classes/{classroom}/assignments: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class ClassroomAssignmentStore extends LegacyRoute implements ClassroomAssignmentStoreEndpoint
{
}
