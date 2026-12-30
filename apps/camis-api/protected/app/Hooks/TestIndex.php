<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\TestIndexEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\TestController@index, at api/tests: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class TestIndex extends LegacyRoute implements TestIndexEndpoint
{
}
