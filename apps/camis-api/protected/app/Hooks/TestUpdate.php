<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\TestUpdateEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\TestController@update, at api/tests/{test}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class TestUpdate extends LegacyRoute implements TestUpdateEndpoint
{
}
