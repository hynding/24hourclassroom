<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\VisitorCountEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\VisitorCountController, at api/analytics/visitor: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class VisitorCount extends LegacyRoute implements VisitorCountEndpoint
{
}
