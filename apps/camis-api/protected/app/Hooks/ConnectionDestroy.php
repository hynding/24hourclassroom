<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\ConnectionDestroyEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\ConnectionController@destroy, at api/connections/{connection}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class ConnectionDestroy extends LegacyRoute implements ConnectionDestroyEndpoint
{
}
