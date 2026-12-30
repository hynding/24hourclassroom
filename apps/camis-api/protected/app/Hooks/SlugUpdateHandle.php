<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\SlugUpdateHandleEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\SlugController@updateHandle, at api/profile/handle: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class SlugUpdateHandle extends LegacyRoute implements SlugUpdateHandleEndpoint
{
}
