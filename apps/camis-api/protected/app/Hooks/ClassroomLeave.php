<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\ClassroomLeaveEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\ClassroomController@leave, at api/classes/{classroom}/membership: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class ClassroomLeave extends LegacyRoute implements ClassroomLeaveEndpoint
{
}
