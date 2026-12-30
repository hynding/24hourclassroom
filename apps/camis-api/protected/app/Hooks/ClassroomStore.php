<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\ClassroomStoreEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\ClassroomController@store, at api/classes: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class ClassroomStore extends LegacyRoute implements ClassroomStoreEndpoint
{
}
