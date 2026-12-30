<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\ClassroomDestroyEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\ClassroomController@destroy, at api/classes/{classroom}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class ClassroomDestroy extends LegacyRoute implements ClassroomDestroyEndpoint
{
}
