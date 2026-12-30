<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\ConnectionUpdateEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\ConnectionController@update, at api/connections/{connection}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class ConnectionUpdate extends LegacyRoute implements ConnectionUpdateEndpoint
{
}
