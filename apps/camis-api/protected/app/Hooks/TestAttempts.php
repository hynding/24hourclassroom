<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\TestAttemptsEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\TestAttemptsController, at api/tests/{test}/attempts: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class TestAttempts extends LegacyRoute implements TestAttemptsEndpoint
{
}
