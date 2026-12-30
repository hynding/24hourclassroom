<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\SlugResolveEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\SlugController@resolve, at api/resolve: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class SlugResolve extends LegacyRoute implements SlugResolveEndpoint
{
}
