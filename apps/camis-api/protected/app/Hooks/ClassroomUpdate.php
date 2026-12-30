<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\ClassroomUpdateEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\ClassroomController@update, at api/classes/{classroom}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class ClassroomUpdate extends LegacyRoute implements ClassroomUpdateEndpoint
{
}
