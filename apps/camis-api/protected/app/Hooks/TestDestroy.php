<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\TestDestroyEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\TestController@destroy, at api/tests/{test}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class TestDestroy extends LegacyRoute implements TestDestroyEndpoint
{
}
