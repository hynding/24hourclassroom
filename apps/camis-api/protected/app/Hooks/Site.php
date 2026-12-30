<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\SiteEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\SiteController, at api/site: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class Site extends LegacyRoute implements SiteEndpoint
{
}
