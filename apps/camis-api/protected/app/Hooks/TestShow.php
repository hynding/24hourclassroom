<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\TestShowEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\TestController@show, at api/tests/{test}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class TestShow extends LegacyRoute implements TestShowEndpoint
{
}
