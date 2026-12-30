<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\ClassroomShowEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\ClassroomController@show, at api/classes/{classroom}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class ClassroomShow extends LegacyRoute implements ClassroomShowEndpoint
{
}
