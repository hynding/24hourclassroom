<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\ConnectionRotateCodeEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\ConnectionController@rotateCode, at api/connections/code: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class ConnectionRotateCode extends LegacyRoute implements ConnectionRotateCodeEndpoint
{
}
