<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\PageViewEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\PageViewController, at api/analytics/view: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class PageView extends LegacyRoute implements PageViewEndpoint
{
}
