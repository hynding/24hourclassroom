<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\ClassroomIndexEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\ClassroomController@index, at api/classes: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class ClassroomIndex extends LegacyRoute implements ClassroomIndexEndpoint
{
}
