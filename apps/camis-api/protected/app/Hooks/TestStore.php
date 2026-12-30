<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\TestStoreEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\TestController@store, at api/tests: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class TestStore extends LegacyRoute implements TestStoreEndpoint
{
}
