<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\SlugShowHandleEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\SlugController@showHandle, at api/profile/handle: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class SlugShowHandle extends LegacyRoute implements SlugShowHandleEndpoint
{
}
