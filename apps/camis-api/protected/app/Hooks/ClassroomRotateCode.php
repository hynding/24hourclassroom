<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\ClassroomRotateCodeEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\ClassroomController@rotateCode, at api/classes/{classroom}/code: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class ClassroomRotateCode extends LegacyRoute implements ClassroomRotateCodeEndpoint
{
}
