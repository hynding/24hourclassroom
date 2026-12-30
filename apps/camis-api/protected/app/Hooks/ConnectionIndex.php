<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\ConnectionIndexEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\ConnectionController@index, at api/connections: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class ConnectionIndex extends LegacyRoute implements ConnectionIndexEndpoint
{
}
