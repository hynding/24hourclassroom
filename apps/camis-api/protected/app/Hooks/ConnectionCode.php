<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\ConnectionCodeEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\ConnectionController@code, at api/connections/code: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class ConnectionCode extends LegacyRoute implements ConnectionCodeEndpoint
{
}
