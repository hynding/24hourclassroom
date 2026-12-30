<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\TestCopyEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\TestCopyController, at api/tests/{test}/copy: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class TestCopy extends LegacyRoute implements TestCopyEndpoint
{
}
