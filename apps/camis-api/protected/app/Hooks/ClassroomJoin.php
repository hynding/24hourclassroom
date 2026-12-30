<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\ClassroomJoinEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\ClassroomController@join, at api/classes/join: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class ClassroomJoin extends LegacyRoute implements ClassroomJoinEndpoint
{
}
