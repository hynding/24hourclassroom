<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\GradingQueueEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\GradingQueueController, at api/grading: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class GradingQueue extends LegacyRoute implements GradingQueueEndpoint
{
}
